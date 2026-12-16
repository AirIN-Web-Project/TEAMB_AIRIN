<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TechnicianTaskController extends Controller
{
    /**
     * PBI-29: Display the list of tasks assigned to the authenticated technician.
     */
    public function index(Request $request)
    {
        $technician = Auth::user()->technician;

        abort_if(!$technician, 403, 'Technician profile not found for this account.');

        $query = Task::with(['report.region', 'report.category'])
            ->where('technician_id', $technician->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->whereHas('report', function ($q) use ($request) {
                $q->where('priority', $request->priority);
            });
        }

        $sort = $request->get('sort', 'deadline_asc');
        if ($sort === 'deadline_desc') {
            $query->orderBy('deadline', 'desc');
        } elseif ($sort === 'newest') {
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderByRaw("CASE WHEN status IN ('assigned', 'in_progress') THEN 0 ELSE 1 END")
                ->orderBy('deadline', 'asc');
        }

        $tasks = $query->paginate(10)->withQueryString();

        $activeTaskCount = Task::where('technician_id', $technician->id)
            ->whereIn('status', ['assigned', 'in_progress'])
            ->count();

        return view('technician.tasks.index', [
            'tasks' => $tasks,
            'technician' => $technician,
            'activeTaskCount' => $activeTaskCount,
        ]);
    }

    /**
     * PBI-30: Display task details including status history and reporter contact.
     */
    public function show(Task $task)
    {
        $technician = Auth::user()->technician;

        abort_if(!$technician, 403, 'Technician profile not found for this account.');

        if ($task->technician_id !== $technician->id || $task->status === 'cancelled') {
            return redirect()
                ->route('technician.tasks.index')
                ->with('error', 'This task is no longer assigned to you.');
        }

        $task->load([
            'report.region',
            'report.category',
            'report.resident',
            'report.statusHistories.changedBy',
            'assignedBy',
        ]);

        return view('technician.tasks.show', [
            'task' => $task,
            'technician' => $technician,
        ]);
    }
}
