<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Resource;
use App\Services\CpmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(private CpmService $cpm)
    {
    }

    public function create(Project $project): View
    {
        $resources = Resource::orderBy('name')->get();
        $activity = new Activity(['duration' => 1, 'status' => 'belum_mulai']);

        return view('activities.create', compact('project', 'activity', 'resources'));
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validateActivity($request);

        $activity = Activity::create([
            'project_id' => $project->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'duration' => $data['duration'],
            'status' => $data['status'],
        ]);

        $activity->resources()->sync($data['resources'] ?? []);

        $this->cpm->recalculate($project);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Aktivitas "' . $activity->name . '" berhasil ditambahkan. Jadwal CPM sudah diperbarui.');
    }

    public function edit(Project $project, Activity $activity): View
    {
        $resources = Resource::orderBy('name')->get();

        return view('activities.edit', compact('project', 'activity', 'resources'));
    }

    public function update(Request $request, Project $project, Activity $activity): RedirectResponse
    {
        $data = $this->validateActivity($request);

        $activity->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'duration' => $data['duration'],
            'status' => $data['status'],
        ]);

        $activity->resources()->sync($data['resources'] ?? []);

        $this->cpm->recalculate($project);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Aktivitas "' . $activity->name . '" berhasil diperbarui. Jadwal CPM sudah dihitung ulang.');
    }

    public function destroy(Project $project, Activity $activity): RedirectResponse
    {
        $name = $activity->name;
        $activity->delete();

        $this->cpm->recalculate($project);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Aktivitas "' . $name . '" berhasil dihapus. Jadwal CPM sudah dihitung ulang.');
    }

    private function validateActivity(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:365'],
            'status' => ['required', Rule::in(array_keys(Activity::STATUSES))],
            'resources' => ['nullable', 'array'],
            'resources.*' => ['integer', 'exists:resources,id'],
        ], [
            'name.required' => 'Nama aktivitas wajib diisi.',
            'duration.required' => 'Durasi wajib diisi.',
            'duration.integer' => 'Durasi harus berupa angka bulat.',
            'duration.min' => 'Durasi minimal 1 hari.',
            'duration.max' => 'Durasi maksimal 365 hari.',
            'status.required' => 'Status aktivitas wajib dipilih.',
        ]);
    }
}
