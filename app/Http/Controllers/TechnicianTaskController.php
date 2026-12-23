<?php

namespace App\Http\Controllers;

use App\Models\ReportStatusHistory;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TechnicianTaskController extends Controller
{
    /**
     * PBI-29: Display the list of tasks assigned to the authenticated technician.
     */
    public function index(Request $request)
    {
        $technician = Auth::user()->technician;

        abort_if(!$technician, 403, 'Technician profile not found for this account.');

        $query = Task::with(['report.region.parent', 'report.category'])
            ->where('technician_id', $technician->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $priority = $request->priority;
            $query->whereHas('report', function ($q) use ($priority) {
                $q->where('priority', $priority)
                    ->orWhere(function ($fallback) use ($priority) {
                        $fallback->whereNull('priority')
                            ->whereHas('category', fn ($cat) => $cat->where('default_priority', $priority));
                    });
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
            'report.region.parent',
            'report.category',
            'report.resident',
            'report.verifiedBy',
            'report.statusHistories.changedBy',
            'assignedBy',
        ]);

        $photoMeta = $this->resolvePhotoMetadata($task->report?->photo_path);

        return view('technician.tasks.show', [
            'task' => $task,
            'technician' => $technician,
            'photoMeta' => $photoMeta,
        ]);
    }

    /**
     * Inspect real photo metadata from storage without hardcoding size or type.
     *
     * @return array{filename: string, extension: string, size: string, exists: bool}|null
     */
    private function resolvePhotoMetadata(?string $path): ?array
    {
        if (! $path) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return [
                    'filename' => basename($path),
                    'extension' => strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: 'IMG'),
                    'size' => Number::fileSize(Storage::disk($disk)->size($path), precision: 1),
                    'exists' => true,
                ];
            }
        }

        return [
            'filename' => basename($path),
            'extension' => strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: 'IMG'),
            'size' => null,
            'exists' => false,
        ];
    }

    /**
     * Serve the resident's report photo securely to the assigned technician (NFR-07).
     */
    public function photo(Task $task): StreamedResponse
    {
        $technician = Auth::user()->technician;

        abort_if(! $technician, 403, 'Technician profile not found for this account.');
        abort_if($task->technician_id !== $technician->id || $task->status === 'cancelled', 403, 'This task is no longer assigned to you.');

        $path = $task->report?->photo_path;
        abort_unless($path, 404);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        abort(404);
    }

    /**
     * PBI-31: Mark an assigned task as "in_progress".
     */
    public function start(Task $task)
    {
        $technician = Auth::user()->technician;

        abort_if(!$technician, 403, 'Technician profile not found for this account.');

        // Ensure the task belongs to the authenticated technician
        if ($task->technician_id !== $technician->id || $task->status === 'cancelled') {
            return redirect()
                ->route('technician.tasks.index')
                ->with('error', 'This task is no longer assigned to you.');
        }

        // Only assigned tasks can be marked as in progress
        if ($task->status !== 'assigned') {
            return redirect()
                ->route('technician.tasks.show', $task)
                ->with('error', 'Only assigned tasks can be marked as in progress.');
        }

        $updated = DB::transaction(function () use ($task) {
            $lockedTask = Task::with('report')->lockForUpdate()->findOrFail($task->id);

            if ($lockedTask->status !== 'assigned') {
                return false;
            }

            $now = now();

            $lockedTask->update([
                'status' => 'in_progress',
                'started_at' => $now,
            ]);

            $lockedTask->report->update([
                'status' => 'in_progress',
            ]);

            ReportStatusHistory::create([
                'report_id' => $lockedTask->report_id,
                'changed_by' => Auth::id(),
                'from_status' => 'assigned',
                'to_status' => 'in_progress',
                'note' => 'Technician started working on this task.',
            ]);

            return true;
        });

        if (! $updated) {
            return redirect()
                ->route('technician.tasks.show', $task)
                ->with('error', 'Only assigned tasks can be marked as in progress.');
        }

        return redirect()
            ->route('technician.tasks.show', $task)
            ->with('success', 'Task has been marked as in progress.');
    }
}
