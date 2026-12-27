<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityDependency;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan Critical Path Method (CPM) dengan hubungan Finish-to-Start (FS).
 *
 * Forward pass  : ES = max(EF predecessor), EF = ES + durasi
 * Backward pass : LF = min(LS successor), LS = LF - durasi
 * Total Float   : LS - ES, aktivitas kritis jika Total Float = 0
 */
class CpmService
{
    /**
     * Hitung CPM untuk sebuah proyek tanpa menulis ke database.
     *
     * @return array{
     *     activities: array<int, array{es:int, ef:int, ls:int, lf:int, total_float:int, is_critical:bool}>,
     *     project_duration: int,
     *     critical_paths: array<int, array<int, int>>,
     *     has_cycle: bool,
     *     topological_order: array<int, int>
     * }
     */
    public function calculate(Project $project): array
    {
        $activities = Activity::where('project_id', $project->id)
            ->orderBy('id')
            ->get(['id', 'duration']);

        $dependencies = ActivityDependency::whereIn('predecessor_id', $activities->pluck('id'))
            ->orWhereIn('successor_id', $activities->pluck('id'))
            ->get(['predecessor_id', 'successor_id'])
            ->filter(fn ($d) => $activities->contains('id', $d->predecessor_id)
                && $activities->contains('id', $d->successor_id))
            ->values();

        $ids = $activities->pluck('id')->all();
        $duration = $activities->pluck('duration', 'id')->all();

        $successors = array_fill_keys($ids, []);
        $predecessors = array_fill_keys($ids, []);
        $indegree = array_fill_keys($ids, 0);

        foreach ($dependencies as $dep) {
            if (! isset($successors[$dep->predecessor_id])) {
                continue;
            }
            if (in_array($dep->successor_id, $successors[$dep->predecessor_id], true)) {
                continue;
            }
            $successors[$dep->predecessor_id][] = $dep->successor_id;
            $predecessors[$dep->successor_id][] = $dep->predecessor_id;
            $indegree[$dep->successor_id]++;
        }

        // Urutan topologis (Kahn). Jika jumlah node < total, ada siklus.
        $queue = [];
        foreach ($ids as $id) {
            if ($indegree[$id] === 0) {
                $queue[] = $id;
            }
        }

        $order = [];
        while ($queue) {
            $current = array_shift($queue);
            $order[] = $current;
            foreach ($successors[$current] as $next) {
                $indegree[$next]--;
                if ($indegree[$next] === 0) {
                    $queue[] = $next;
                }
            }
        }

        $hasCycle = count($order) !== count($ids);

        $result = [
            'activities' => [],
            'project_duration' => 0,
            'critical_paths' => [],
            'has_cycle' => $hasCycle,
            'topological_order' => $order,
        ];

        if ($hasCycle) {
            return $result;
        }

        // ---------- Forward pass ----------
        $es = [];
        $ef = [];
        foreach ($order as $id) {
            $es[$id] = 0;
            foreach ($predecessors[$id] as $p) {
                $es[$id] = max($es[$id], $ef[$p]);
            }
            $ef[$id] = $es[$id] + $duration[$id];
        }

        $projectDuration = $ef ? max($ef) : 0;

        // ---------- Backward pass ----------
        $ls = [];
        $lf = [];
        foreach (array_reverse($order) as $id) {
            $lf[$id] = $projectDuration;
            foreach ($successors[$id] as $s) {
                $lf[$id] = min($lf[$id], $ls[$s]);
            }
            $ls[$id] = $lf[$id] - $duration[$id];
        }

        foreach ($ids as $id) {
            $float = $ls[$id] - $es[$id];
            $result['activities'][$id] = [
                'es' => $es[$id],
                'ef' => $ef[$id],
                'ls' => $ls[$id],
                'lf' => $lf[$id],
                'total_float' => $float,
                'is_critical' => $float === 0,
            ];
        }

        $result['project_duration'] = $projectDuration;
        $result['critical_paths'] = $this->findCriticalPaths($ids, $successors, $result['activities'], $duration);

        return $result;
    }

    /**
     * Simpan hasil CPM (ES, EF, LS, LF, Total Float, kritis, tanggal) ke tabel activities.
     */
    public function recalculate(Project $project): array
    {
        $result = $this->calculate($project);

        if ($result['has_cycle']) {
            return $result;
        }

        $start = $project->start_date ? Carbon::parse($project->start_date) : Carbon::today();

        DB::transaction(function () use ($project, $result, $start) {
            $activities = Activity::where('project_id', $project->id)->get();
            foreach ($activities as $activity) {
                $calc = $result['activities'][$activity->id] ?? null;
                if (! $calc) {
                    continue;
                }

                $activity->es = $calc['es'];
                $activity->ef = $calc['ef'];
                $activity->ls = $calc['ls'];
                $activity->lf = $calc['lf'];
                $activity->total_float = $calc['total_float'];
                $activity->is_critical = $calc['is_critical'];
                $activity->start_date = $start->copy()->addDays($calc['es']);
                $activity->end_date = $start->copy()->addDays($calc['ef'] - 1);
                $activity->save();
            }
        });

        return $result;
    }

    /**
     * Cek apakah menambahkan dependensi predecessor -> successor akan membuat siklus.
     * Siklus terjadi jika successor sudah bisa mencapai predecessor.
     */
    public function createsCycle(int $predecessorId, int $successorId): bool
    {
        if ($predecessorId === $successorId) {
            return true;
        }

        $edges = ActivityDependency::get(['predecessor_id', 'successor_id']);

        $successors = [];
        foreach ($edges as $edge) {
            $successors[$edge->predecessor_id][] = $edge->successor_id;
        }

        // Telusuri dari successor; jika predecessor tercapai maka ada siklus.
        $stack = [$successorId];
        $visited = [$successorId => true];

        while ($stack) {
            $node = array_pop($stack);
            foreach ($successors[$node] ?? [] as $next) {
                if ($next === $predecessorId) {
                    return true;
                }
                if (! isset($visited[$next])) {
                    $visited[$next] = true;
                    $stack[] = $next;
                }
            }
        }

        return false;
    }

    /**
     * Cari semua jalur kritis: rangkaian aktivitas kritis yang terhubung
     * dengan ES(successor) = EF(predecessor) dari aktivitas awal hingga akhir proyek.
     *
     * @return array<int, array<int, int>>
     */
    private function findCriticalPaths(array $ids, array $successors, array $calc, array $duration): array
    {
        $critical = array_values(array_filter($ids, fn ($id) => $calc[$id]['is_critical']));

        // Aktivitas kritis yang tidak punya predecessor kritis terhubung.
        $startNodes = [];
        $hasCriticalPred = [];
        foreach ($critical as $id) {
            foreach ($successors[$id] as $next) {
                if (($calc[$next]['is_critical'] ?? false) && $calc[$next]['es'] === $calc[$id]['ef']) {
                    $hasCriticalPred[$next] = true;
                }
            }
        }
        foreach ($critical as $id) {
            if (! isset($hasCriticalPred[$id])) {
                $startNodes[] = $id;
            }
        }

        $paths = [];
        $maxPaths = 50;

        $dfs = function (int $node, array $path) use (&$dfs, &$paths, $successors, $calc, $maxPaths) {
            if (count($paths) >= $maxPaths) {
                return;
            }

            $path[] = $node;

            $extended = false;
            foreach ($successors[$node] as $next) {
                if (($calc[$next]['is_critical'] ?? false) && $calc[$next]['es'] === $calc[$node]['ef']) {
                    $extended = true;
                    $dfs($next, $path);
                }
            }

            if (! $extended) {
                $paths[] = $path;
            }
        };

        foreach ($startNodes as $startNode) {
            $dfs($startNode, []);
        }

        return $paths;
    }
}
