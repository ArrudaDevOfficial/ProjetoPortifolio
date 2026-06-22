<?php

namespace App\Http\Controllers;

use App\Models\TaskTimeEstimate;
use Illuminate\Http\Request;

class TaskTimeEstimateController extends Controller
{
    public function index()
    {
        $estimates = TaskTimeEstimate::orderBy('content_type')->get();
        return view('productivity.estimates', compact('estimates'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'estimates'                 => 'required|array',
            'estimates.*.id'            => 'required|exists:task_time_estimates,id',
            'estimates.*.estimated_hours' => 'required|numeric|min:0.5|max:200',
        ]);

        foreach ($request->estimates as $item) {
            TaskTimeEstimate::where('id', $item['id'])
                ->update(['estimated_hours' => $item['estimated_hours']]);
        }

        return redirect()->route('admin.productivity')
            ->with('success', 'Tempos padrão atualizados com sucesso.');
    }
}