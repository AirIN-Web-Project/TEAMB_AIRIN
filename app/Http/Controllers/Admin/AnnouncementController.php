<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $announcements = Announcement::with('region')->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.trim($request->q).'%'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('admin.announcements.form', ['announcement' => new Announcement, 'regions' => Region::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $publishNow = ($data['submission_action'] ?? 'draft') === 'publish';
        unset($data['submission_action']);

        $data['is_published'] = $publishNow;
        if ($publishNow && $data['published_at'] === null) {
            $data['published_at'] = now();
        }

        $announcement = Announcement::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.announcements.edit', $announcement)->with('success', 'Announcement created.');
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.form', ['announcement' => $announcement, 'regions' => Region::orderBy('name')->get()]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $this->validated($request);
        $publishNow = ($data['submission_action'] ?? 'draft') === 'publish';
        unset($data['submission_action']);

        if (($data['published_at'] ?? null) === $announcement->published_at?->format('Y-m-d')) {
            unset($data['published_at']);
        }
        if (($data['expires_at'] ?? null) === $announcement->expires_at?->format('Y-m-d')) {
            unset($data['expires_at']);
        }

        $data['is_published'] = $publishNow;
        if ($publishNow && array_key_exists('published_at', $data) && $data['published_at'] === null) {
            $data['published_at'] = now();
        }

        $announcement->update($data);

        return back()->with('success', 'Announcement updated.');
    }

    public function publish(Announcement $announcement)
    {
        Announcement::query()->whereKey($announcement->getKey())->update([
            'is_published' => true,
            'published_at' => DB::raw('COALESCE(published_at, CURRENT_TIMESTAMP)'),
            'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
        ]);

        return back()->with('success', 'Announcement published.');
    }

    public function unpublish(Announcement $announcement)
    {
        $announcement->update(['is_published' => false]);

        return back()->with('success', 'Announcement unpublished.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('success', 'Announcement deleted.');
    }

    private function validated(Request $request): array
    {
        $existing = $request->route('announcement');
        $existingExpiry = $existing instanceof Announcement ? $existing->expires_at?->format('Y-m-d') : null;
        $existingPublish = $existing instanceof Announcement ? $existing->published_at?->format('Y-m-d') : null;
        $expiryUnchanged = $existing instanceof Announcement
            && $request->input('expires_at') === $existingExpiry
            && $request->input('published_at') === $existingPublish;
        $expiryRules = ['nullable', 'date'];
        if (! $expiryUnchanged) {
            $expiryRules[] = 'after:'.($request->input('published_at') ?: 'today');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'body' => ['required', 'string', 'max:50000'],
            'region_id' => ['nullable', 'integer', 'exists:regions,id'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => $expiryRules,
            'submission_action' => ['nullable', 'in:draft,publish'],
        ]);
        $data['published_at'] = $data['published_at'] ?? null;
        $data['expires_at'] = $data['expires_at'] ?? null;

        return $data;
    }
}
