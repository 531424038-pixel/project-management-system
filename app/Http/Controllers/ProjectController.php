<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityDependency;
use App\Models\Project;
use App\Models\Resource;
use App\Services\CpmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private CpmService $cpm)
    {
    }

    public function index(): View
    {
        $projects = Project::with('activities')->withCount('activities')->latest()->get();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        return view('projects.create', ['project' => new Project(['status' => 'perencanaan'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProject($request);
        $data['user_id'] = $request->user()->id;

        $project = Project::create($data);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Proyek berhasil dibuat. Tambahkan aktivitas untuk mulai menyusun jadwal.');
    }

    public function show(Project $project): View
    {
        $result = $this->cpm->recalculate($project);

        $project->load(['activities.resources', 'activities.predecessors']);
        $activities = $project->activities;
        $activitiesById = $activities->keyBy('id');

        $dependencies = ActivityDependency::whereIn('predecessor_id', $activities->pluck('id'))
            ->with(['predecessor', 'successor'])
            ->get()
            ->filter(fn ($d) => $activitiesById->has($d->successor_id))
            ->values();

        $criticalPaths = collect($result['critical_paths'])->map(
            fn (array $path) => collect($path)->map(fn ($id) => $activitiesById->get($id))->filter()->values()
        )->filter(fn ($path) => $path->isNotEmpty());

        $resources = Resource::orderBy('name')->get();

        return view('projects.show', compact('project', 'activities', 'dependencies', 'criticalPaths', 'resources', 'result'));
    }

    public function edit(Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validateProject($request, $project);
        $project->update($data);

        $this->cpm->recalculate($project->fresh());

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Proyek berhasil diperbarui dan jadwal dihitung ulang.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Proyek beserta aktivitasnya berhasil dihapus.');
    }

    private function validateProject(Request $request, ?Project $project = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('projects', 'code')->ignore($project?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Project::STATUSES))],
        ], [
            'name.required' => 'Nama proyek wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'status.required' => 'Status proyek wajib dipilih.',
        ]);

        $data['code'] = isset($data['code']) && trim($data['code']) !== '' ? trim($data['code']) : null;

        return $data;
    }
}
