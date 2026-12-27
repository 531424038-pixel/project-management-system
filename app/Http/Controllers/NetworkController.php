<?php

namespace App\Http\Controllers;

use App\Models\ActivityDependency;
use App\Models\Project;
use App\Services\CpmService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NetworkController extends Controller
{
    private const NODE_W = 188;

    private const NODE_H = 96;

    private const COL_GAP = 74;

    private const ROW_GAP = 26;

    private const MARGIN = 28;

    public function __construct(private CpmService $cpm)
    {
    }

    public function show(Project $project): View
    {
        $result = $this->cpm->recalculate($project);
        $project->load('activities');

        $activities = $project->activities->keyBy('id');
        $order = $result['topological_order'];

        $dependencies = ActivityDependency::whereIn('predecessor_id', $activities->pluck('id'))
            ->get()
            ->filter(fn ($d) => $activities->has($d->successor_id))
            ->values();

        // Level node = panjang jalur terpanjang dari aktivitas awal (berdasarkan jumlah predecessor)
        $predecessors = [];
        $successors = [];
        foreach ($dependencies as $dep) {
            $predecessors[$dep->successor_id][] = $dep->predecessor_id;
            $successors[$dep->predecessor_id][] = $dep->successor_id;
        }

        $level = [];
        foreach ($order as $id) {
            $level[$id] = 0;
            foreach ($predecessors[$id] ?? [] as $p) {
                $level[$id] = max($level[$id], ($level[$p] ?? 0) + 1);
            }
        }

        // Kelompokkan per level, urutkan berdasarkan ES lalu ID
        $columns = [];
        foreach ($order as $id) {
            $columns[$level[$id]][] = $id;
        }
        ksort($columns);

        $letters = [];
        $letterIndex = 0;
        foreach ($order as $id) {
            $letters[$id] = $this->letter($letterIndex++);
        }

        $nodes = [];
        $rowCount = 0;
        foreach ($columns as $col => $ids) {
            usort($ids, function ($a, $b) use ($activities) {
                $actA = $activities[$a];
                $actB = $activities[$b];

                return [$actA->es, $a] <=> [$actB->es, $b];
            });

            foreach ($ids as $row => $id) {
                $act = $activities[$id];
                $x = self::MARGIN + $col * (self::NODE_W + self::COL_GAP);
                $y = self::MARGIN + $row * (self::NODE_H + self::ROW_GAP);

                $nodes[$id] = [
                    'id' => $id,
                    'letter' => $letters[$id],
                    'x' => $x,
                    'y' => $y,
                    'cx' => $x + self::NODE_W / 2,
                    'cy' => $y + self::NODE_H / 2,
                    'name_lines' => $this->wrapText($act->name),
                    'full_name' => $act->name,
                    'es' => $act->es,
                    'ef' => $act->ef,
                    'ls' => $act->ls,
                    'lf' => $act->lf,
                    'duration' => $act->duration,
                    'total_float' => $act->total_float,
                    'is_critical' => (bool) $act->is_critical,
                    'status' => $act->status_label,
                ];
                $rowCount = max($rowCount, $row + 1);
            }
        }

        $edges = [];
        foreach ($dependencies as $dep) {
            $from = $nodes[$dep->predecessor_id];
            $to = $nodes[$dep->successor_id];

            $x1 = $from['x'] + self::NODE_W;
            $y1 = $from['cy'];
            $x2 = $to['x'];
            $y2 = $to['cy'];
            $dx = max(36, abs($x2 - $x1) / 2);

            $edges[] = [
                'path' => sprintf('M %d %d C %d %d, %d %d, %d %d', $x1, $y1, $x1 + $dx, $y1, $x2 - $dx, $y2, $x2 - 2, $y2),
                'critical' => $from['is_critical'] && $to['is_critical'] && $to['es'] === $from['ef'],
                'title' => $from['full_name'] . ' → ' . $to['full_name'] . ' (FS)',
            ];
        }

        $maxLevel = $columns ? max(array_keys($columns)) : 0;
        $width = self::MARGIN * 2 + ($maxLevel + 1) * self::NODE_W + $maxLevel * self::COL_GAP;
        $height = self::MARGIN * 2 + max($rowCount, 1) * self::NODE_H + max($rowCount - 1, 0) * self::ROW_GAP;

        return view('network.show', [
            'project' => $project,
            'nodes' => $nodes,
            'edges' => $edges,
            'width' => $width,
            'height' => $height,
            'nodeW' => self::NODE_W,
            'nodeH' => self::NODE_H,
            'hasCycle' => $result['has_cycle'],
        ]);
    }

    private function letter(int $index): string
    {
        $letters = '';
        $index++;
        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)) . $letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    }

    /**
     * Pecah nama aktivitas menjadi maksimal 2 baris (sekitar 27 karakter per baris).
     *
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars = 27, int $maxLines = 2): array
    {
        $words = preg_split('/\s+/', trim($text));
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if (mb_strlen($candidate) <= $maxChars) {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
                if (count($lines) === $maxLines) {
                    break;
                }
            }
        }

        if (count($lines) < $maxLines && $current !== '') {
            $lines[] = $current;
        }

        if (count($lines) === $maxLines) {
            $joined = implode(' ', $lines);
            if (mb_strlen($joined) < mb_strlen(trim($text))) {
                $lines[$maxLines - 1] = Str::limit($lines[$maxLines - 1], $maxChars - 1, '…');
            }
        }

        return $lines;
    }
}
