<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Task;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ProductivityController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end   = Carbon::parse($month . '-01')->endOfMonth();

        $employees = Employee::where('is_active', true)->get();

        $report = $employees->map(function ($employee) use ($start, $end) {

            $tasks = Task::with('contentType')
                ->where('employee_id', $employee->id)
                ->whereBetween('approved_at', [$start, $end])
                ->whereNotNull('approved_at')
                ->get();

            $totalTasks = $tasks->count();

            if ($totalTasks === 0) {
                return [
                    'employee'       => $employee,
                    'total_tasks'    => 0,
                    'avg_efficiency' => null,
                    'late_rate'      => null,
                    'score'          => null,
                    'low_volume'     => true,
                ];
            }

            $efficiencies = [];
            $lateCount = 0;

            foreach ($tasks as $task) {
                $estimatedHours = $task->contentType?->estimated_hours;

                if ($estimatedHours && $task->created_at && $task->approved_at) {
                    $realHours = $task->created_at->diffInHours($task->approved_at);
                    $realHours = max($realHours, 0.5);

                    $efficiency = ($estimatedHours / $realHours) * 100;
                    $efficiencies[] = min($efficiency, 150);
                }

                if ($task->due_date && $task->approved_at && $task->approved_at->gt($task->due_date)) {
                    $lateCount++;
                }
            }

            $avgEfficiency = count($efficiencies) > 0
                ? round(array_sum($efficiencies) / count($efficiencies), 1)
                : null;

            $lateRate = round(($lateCount / $totalTasks) * 100, 1);
            $penalty  = $lateRate * 0.4;
            $score    = $avgEfficiency !== null
                ? max(0, min(100, round($avgEfficiency - $penalty)))
                : null;

            return [
                'employee'       => $employee,
                'total_tasks'    => $totalTasks,
                'avg_efficiency' => $avgEfficiency,
                'late_rate'      => $lateRate,
                'score'          => $score,
                'low_volume'     => $totalTasks < 3,
            ];
        });

        return view('productivity.index', [
            'report'        => $report,
            'selectedMonth' => $month,
        ]);
    }
}