@extends('layouts.app')

@section('title', 'Announcements — CampusVote Admin')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <div>
        <h1>Election Announcements</h1>
        <p class="muted" style="margin: 0;">Publish in-app updates for all voters or specific elections.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-cream">Back to Dashboard</a>
</div>

<div class="grid-2">
    <div class="card">
        <h2>New Announcement</h2>
        <form method="POST" action="{{ route('admin.announcements.store') }}" data-loading-submit>
            @csrf

            <div class="form-group">
                <label for="ann_election">Target Election (Optional)</label>
                <select id="ann_election" name="election_id">
                    <option value="">All Voters (Campus-Wide)</option>
                    @foreach($elections as $election)
                        <option value="{{ $election->id }}" @selected((string) old('election_id') === (string) $election->id)>
                            {{ $election->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="ann_title">Title</label>
                <input id="ann_title" type="text" name="title" value="{{ old('title') }}" required maxlength="160">
            </div>

            <div class="form-group">
                <label for="ann_body">Message</label>
                <textarea id="ann_body" name="body" required maxlength="2000">{{ old('body') }}</textarea>
            </div>

            <div class="form-group">
                <label class="checkbox-item">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', '1') === '1')>
                    <span>Publish immediately in voter portals</span>
                </label>
            </div>

            <button type="submit" class="btn btn-lime">Create Announcement</button>
        </form>
    </div>

    <div class="card">
        <h2>Announcements ({{ $announcements->total() }})</h2>
        @if($announcements->isEmpty())
            <p class="muted" style="margin: 0;">No announcements created yet.</p>
        @else
            @foreach($announcements as $announcement)
                <div class="announcement-card">
                    <div class="flex-between" style="margin-bottom: 0.5rem;">
                        <span class="badge {{ $announcement->is_published ? 'badge-open' : 'badge-draft' }}">
                            {{ $announcement->is_published ? 'Published' : 'Draft' }}
                        </span>
                        <span class="muted">
                            {{ $announcement->election?->title ?? 'Campus-Wide' }}
                            · {{ \App\Models\Election::formatIst($announcement->published_at ?? $announcement->created_at) }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label>Target Election</label>
                            <select name="election_id">
                                <option value="">All Voters (Campus-Wide)</option>
                                @foreach($elections as $election)
                                    <option value="{{ $election->id }}" @selected($announcement->election_id === $election->id)>
                                        {{ $election->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" value="{{ $announcement->title }}" required maxlength="160">
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="body" required maxlength="2000">{{ $announcement->body }}</textarea>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-item">
                                <input type="checkbox" name="is_published" value="1" @checked($announcement->is_published)>
                                <span>Published</span>
                            </label>
                        </div>
                        <div class="actions-row">
                            <button type="submit" class="btn btn-yellow btn-sm">Save Changes</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}" style="margin-top: 0.5rem;"
                        data-confirm-title="Delete Announcement"
                        data-confirm-body="Permanently delete '{{ $announcement->title }}'?"
                        data-confirm-label="Delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            @endforeach

            @if($announcements->hasPages())
                <div class="pagination-row">
                    @if($announcements->onFirstPage())
                        <span class="btn btn-cream btn-sm" aria-disabled="true">Previous</span>
                    @else
                        <a href="{{ $announcements->previousPageUrl() }}" class="btn btn-cream btn-sm">Previous</a>
                    @endif
                    <span class="muted">Page {{ $announcements->currentPage() }} of {{ $announcements->lastPage() }}</span>
                    @if($announcements->hasMorePages())
                        <a href="{{ $announcements->nextPageUrl() }}" class="btn btn-cream btn-sm">Next</a>
                    @else
                        <span class="btn btn-cream btn-sm" aria-disabled="true">Next</span>
                    @endif
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
