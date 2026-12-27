<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Resource;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $projects = Project::with('activities')->withCount('activities')->orderByDesc('created_at')->get();

        $totalActivities = Activity::count();
        $doneActivities = Activity::where('status', 'selesai')->count();
        $runningActivities = Activity::where('status', 'berjalan')->count();
        $criticalActivities = Activity::where('is_critical', true)->count();

        $stats = [
            'projects' => $projects->count(),
            'running_projects' => $projects->where('status', 'berjalan')->count(),
            'activities' => $totalActivities,
            'done_activities' => $doneActivities,
            'running_activities' => $runningActivities,
            'critical_activities' => $criticalActivities,
            'resources' => Resource::count(),
            'avg_progress' => $projects->count() ? (int) round($projects->avg('progress')) : 0,
        ];

        $statusCounts = [
            'belum_mulai' => Activity::where('status', 'belum_mulai')->count(),
            'berjalan' => $runningActivities,
            'selesai' => $doneActivities,
            'tertunda' => Activity::where('status', 'tertunda')->count(),
        ];

        $today = now()->startOfDay();

        $upcoming = Activity::with('project')
            ->where('status', '!=', 'selesai')
            ->whereNotNull('end_date')
            ->orderBy('end_date')
            ->limit(6)
            ->get();

        $criticalList = Activity::with('project')
            ->where('is_critical', true)
            ->where('status', '!=', 'selesai')
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        $resourceLoads = Resource::withCount('activities')
            ->orderByDesc('activities_count')
            ->orderBy('name')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'projects',
            'stats',
            'statusCounts',
            'upcoming',
            'criticalList',
            'resourceLoads',
            'today'
        ));
    }
}
