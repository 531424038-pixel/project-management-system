<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityDependency;
use App\Models\Project;
use App\Services\CpmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DependencyController extends Controller
{
    public function __construct(private CpmService $cpm)
    {
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'predecessor_id' => ['required', 'integer', 'exists:activities,id'],
            'successor_id' => ['required', 'integer', 'exists:activities,id'],
        ], [
            'predecessor_id.required' => 'Aktivitas predecessor wajib dipilih.',
            'successor_id.required' => 'Aktivitas successor wajib dipilih.',
        ]);

        $backend = redirect()->route('projects.show', $project)->withInput();

        $predecessor = Activity::findOrFail($data['predecessor_id']);
        $successor = Activity::findOrFail($data['successor_id']);

        if ($predecessor->project_id !== $project->id || $successor->project_id !== $project->id) {
            return $backend->with('error', 'Kedua aktivitas harus berasal dari proyek yang sama.');
        }

        if ($predecessor->id === $successor->id) {
            return $backend->with('error', 'Aktivitas tidak dapat menjadi predecessor untuk dirinya sendiri.');
        }

        $exists = ActivityDependency::where('predecessor_id', $predecessor->id)
            ->where('successor_id', $successor->id)
            ->exists();

        if ($exists) {
            return $backend->with('error', 'Dependensi tersebut sudah ada.');
        }

        if ($this->cpm->createsCycle($predecessor->id, $successor->id)) {
            return $backend->with(
                'error',
                'Dependensi ditolak: menambahkan "' . $predecessor->name . '" → "' . $successor->name
                . '" akan membentuk ketergantungan melingkar (circular dependency).'
            );
        }

        ActivityDependency::create([
            'predecessor_id' => $predecessor->id,
            'successor_id' => $successor->id,
            'type' => 'FS',
        ]);

        $this->cpm->recalculate($project);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Dependensi "' . $predecessor->name . '" → "' . $successor->name . '" (Finish-to-Start) ditambahkan. Jadwal CPM sudah diperbarui.');
    }

    public function destroy(Project $project, ActivityDependency $dependency): RedirectResponse
    {
        $predecessor = $dependency->predecessor;
        $successor = $dependency->successor;

        if (! $predecessor || ! $successor || $predecessor->project_id !== $project->id) {
            return redirect()->route('projects.show', $project)->with('error', 'Dependensi tidak ditemukan pada proyek ini.');
        }

        $dependency->delete();
        $this->cpm->recalculate($project);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', 'Dependensi "' . $predecessor->name . '" → "' . $successor->name . '" dihapus. Jadwal CPM sudah diperbarui.');
    }
}
