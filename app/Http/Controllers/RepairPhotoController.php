<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RepairPhotoController extends Controller
{
    /**
     * Show a repair's proof photo from the private disk (PBI-33).
     */
    public function __invoke(Report $report): StreamedResponse
    {
        Gate::authorize('viewRepairPhoto', $report);

        abort_unless($report->repair_photo_path && Storage::disk('local')->exists($report->repair_photo_path), 404);

        return Storage::disk('local')->response($report->repair_photo_path, $report->repair_photo_name);
    }
}
