<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportPhotoController extends Controller
{
    /**
     * Show a report's photo. Photos are kept on the private disk, so only users
     * allowed to view the report can open them.
     */
    public function __invoke(Report $report): StreamedResponse
    {
        Gate::authorize('view', $report);

        abort_unless($report->photo_path && Storage::disk('local')->exists($report->photo_path), 404);

        return Storage::disk('local')->response($report->photo_path);
    }
}
