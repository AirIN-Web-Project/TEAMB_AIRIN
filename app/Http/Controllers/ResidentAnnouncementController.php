<?php

namespace App\Http\Controllers;

use App\Models\Announcement;

class ResidentAnnouncementController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $announcements = Announcement::visible()->where(fn ($q) => $q->whereNull('region_id')->orWhere('region_id', $user->region_id))->with('region')->latest('published_at')->paginate(10);

        return view('resident.announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement)
    {
        abort_unless(Announcement::visible()->where(fn ($q) => $q->whereNull('region_id')->orWhere('region_id', request()->user()->region_id))->whereKey($announcement->id)->exists(), 404);
        $announcement->load('region');

        return view('resident.announcements.show', compact('announcement'));
    }
}
