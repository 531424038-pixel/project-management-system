<?php

namespace App\Http\Controllers;

use App\Models\ActivityDependency;
use App\Models\Project;
use App\Services\CpmService;
use Carbon\Carbon;
use Illuminate\View\View;

class GanttController extends Controller
{
    private const DAY_WIDTH = 34;

    private const ROW_HEIGHT = 46;

    private const LABEL_WIDTH = 300;

    private const DOW_SHORT = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function show(Project $project, CpmService $cpm): View
    {
        $result = $cpm->recalculate($project);
        $project->load('activities');

        $activities = $project->activities
            ->sortBy([['es', 'asc'], ['id', 'asc']])
            ->values();

        $totalDays = max((int) $result['project_duration'], 1);
        $start = $project->start_date->copy()->startOfDay();
        $dayWidth = self::DAY_WIDTH;
        $rowHeight = self::ROW_HEIGHT;

        // Header hari dan bulan
        $days = [];
        $months = [];
        for ($i = 0; $i < $totalDays; $i++) {
            $date = $start->copy()->addDays($i);
            $dow = $date->dayOfWeek;
            $days[] = [
                'date' => $date,
                'num' => $date->day,
                'dow' => self::DOW_SHORT[$dow],
                'weekend' => $dow === 0 || $dow === 6,
            ];

            $key = $date->format('Y-m');
            if (! isset($months[$key])) {
                $months[$key] = [
                    'label' => self::MONTHS[$date->month] . ' ' . $date->year,
                    'span' => 0,
                ];
            }
            $months[$key]['span']++;
        }

        // Posisi baris
        $rowIndex = [];
        foreach ($activities as $index => $activity) {
            $rowIndex[$activity->id] = $index;
        }

        $rowsHeight = max($activities->count(), 1) * $rowHeight;
        $timelineWidth = $totalDays * $dayWidth;

        // Panah dependensi (koordinat relatif terhadap area timeline)
        $allDependencies = ActivityDependency::whereIn('predecessor_id', $activities->pluck('id'))
            ->get()
            ->filter(fn ($d) => isset($rowIndex[$d->successor_id]));

        $arrows = [];
        foreach ($allDependencies as $dep) {
            $pred = $activities->firstWhere('id', $dep->predecessor_id);
            $succ = $activities->firstWhere('id', $dep->successor_id);

            $x1 = $pred->ef * $dayWidth - 2;
            $x2 = $succ->es * $dayWidth + 1;
            $y1 = $rowIndex[$pred->id] * $rowHeight + $rowHeight / 2;
            $y2 = $rowIndex[$succ->id] * $rowHeight + $rowHeight / 2;

            $elbow = $x1 + 9;
            $arrows[] = [
                'path' => sprintf('M %d %d H %d V %d H %d', $x1, $y1, $elbow, $y2, max($x2 - 2, $elbow + 2)),
                'critical' => $pred->is_critical && $succ->is_critical && $succ->es === $pred->ef,
            ];
        }

        // Garis "hari ini"
        $today = Carbon::today();
        $todayOffset = (int) round($start->diffInDays($today, false));
        $todayVisible = $todayOffset >= 0 && $todayOffset < $totalDays;

        return view('gantt.show', [
            'project' => $project,
            'activities' => $activities,
            'days' => $days,
            'months' => $months,
            'dayWidth' => $dayWidth,
            'rowHeight' => $rowHeight,
            'labelWidth' => self::LABEL_WIDTH,
            'timelineWidth' => $timelineWidth,
            'rowsHeight' => $rowsHeight,
            'arrows' => $arrows,
            'todayOffset' => $todayOffset,
            'todayVisible' => $todayVisible,
            'cpmDuration' => (int) $result['project_duration'],
        ]);
    }
}
