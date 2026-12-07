<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Election;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::query()
            ->with(['election:id,title', 'creator:id,email'])
            ->latest('id')
            ->paginate(15);

        $elections = Election::query()
            ->orderByDesc('created_at')
            ->get(['id', 'title', 'status']);

        return view('admin.announcements.index', compact('announcements', 'elections'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        DB::transaction(function () use ($request, $validated): void {
            $published = (bool) ($validated['is_published'] ?? true);

            $announcement = Announcement::query()->create([
                'election_id' => $validated['election_id'] ?? null,
                'created_by' => $request->user()->id,
                'title' => $validated['title'],
                'body' => $validated['body'],
                'is_published' => $published,
                'published_at' => $published ? now() : null,
            ]);

            AuditLog::record(
                $request->user(),
                'announcement.created',
                "Created announcement #{$announcement->id}: {$announcement->title}",
                Announcement::class,
                $announcement->id,
                ['election_id' => $announcement->election_id, 'is_published' => $published],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement published.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $this->validateAnnouncement($request);

        DB::transaction(function () use ($request, $announcement, $validated): void {
            $published = (bool) ($validated['is_published'] ?? false);

            $announcement->update([
                'election_id' => $validated['election_id'] ?? null,
                'title' => $validated['title'],
                'body' => $validated['body'],
                'is_published' => $published,
                'published_at' => $published ? ($announcement->published_at ?? now()) : null,
            ]);

            AuditLog::record(
                $request->user(),
                'announcement.updated',
                "Updated announcement #{$announcement->id}: {$announcement->title}",
                Announcement::class,
                $announcement->id,
                ['election_id' => $announcement->election_id, 'is_published' => $published],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement updated.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        DB::transaction(function () use ($request, $announcement): void {
            $id = $announcement->id;
            $title = $announcement->title;
            $announcement->delete();

            AuditLog::record(
                $request->user(),
                'announcement.deleted',
                "Deleted announcement #{$id}: {$title}",
                Announcement::class,
                $id,
                [],
                $request->ip()
            );
        });

        return redirect()
            ->route('admin.announcements.index')
            ->with('status', 'Announcement removed.');
    }

    private function validateAnnouncement(Request $request): array
    {
        return $request->validate([
            'election_id' => ['nullable', 'integer', 'exists:elections,id'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
        ]);
    }
}
