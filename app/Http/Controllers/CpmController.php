<?php

namespace App\Http\Controllers;

use App\Models\ActivityDependency;
use App\Models\Project;
use App\Services\CpmService;
use Illuminate\View\View;

class CpmController extends Controller
{
    public function __construct(private CpmService $cpm)
    {
    }

    public function show(Project $project): View
    {
        $result = $this->cpm->recalculate($project);
        $project->load(['activities.resources']);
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

        return view('cpm.show', compact('project', 'activities', 'dependencies', 'criticalPaths', 'result'));
    }
}
