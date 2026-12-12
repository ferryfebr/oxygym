<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Models\Announcement;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Announcement::class);

        return view('manage.announcements.index', [
            'announcements' => Announcement::latest('published_at')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Announcement::class);

        return view('manage.announcements.form', [
            'announcement' => new Announcement(['published_at' => now(), 'is_active' => true]),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $announcement = Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'published_at' => $data['published_at'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'created_by' => $request->user()->id,
        ]);

        (new ActivityLogger)->log('activity', 'announcement.created', $announcement, null, $announcement->only([
            'title', 'published_at', 'expires_at', 'is_active',
        ]));

        return redirect()->route('manage.announcements.index')->with('status', 'Pengumuman dibuat.');
    }

    public function edit(Announcement $announcement): View
    {
        $this->authorize('update', $announcement);

        return view('manage.announcements.form', compact('announcement'));
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);
        $data = $request->validated();
        $old = $announcement->only(['title', 'body', 'published_at', 'expires_at', 'is_active']);

        $announcement->update([
            'title' => $data['title'],
            'body' => $data['body'],
            'published_at' => $data['published_at'],
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        (new ActivityLogger)->log('activity', 'announcement.updated', $announcement, $old, $announcement->only([
            'title', 'published_at', 'expires_at', 'is_active',
        ]));

        return redirect()->route('manage.announcements.index')->with('status', 'Pengumuman diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $announcement->delete();

        (new ActivityLogger)->log('activity', 'announcement.deleted', $announcement, $announcement->only(['title']), [
            'reason' => $reason,
        ]);

        return redirect()->route('manage.announcements.index')->with('status', 'Pengumuman dihapus.');
    }
}
