@extends('layouts.app')

@section('title', 'Create Election — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <h1>Create Election</h1>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-cream">Back to Dashboard</a>
</div>

<div class="card">
    <form method="POST" action="{{ route('admin.elections.store') }}" data-loading-submit>
        @csrf

        <div class="form-group">
            <label for="title">Election Title</label>
            <input id="title" type="text" name="title" value="{{ old('title') }}" required maxlength="160">
        </div>

        <div class="form-group">
            <label for="description">Description / Purpose</label>
            <textarea id="description" name="description" required maxlength="2000">{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label for="rules">Election Rules &amp; Instructions (Optional)</label>
            <textarea id="rules" name="rules" maxlength="2000">{{ old('rules') }}</textarea>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="starts_at">Start Time (Asia/Kolkata IST)</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', now('Asia/Kolkata')->addHour()->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="form-group">
                <label for="ends_at">End Time (Asia/Kolkata IST)</label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', now('Asia/Kolkata')->addDays(2)->format('Y-m-d\TH:i')) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="result_visibility">Result Release Policy</label>
            <select id="result_visibility" name="result_visibility" required>
                @foreach($visibilityOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('result_visibility', \App\Models\Election::VISIBILITY_MANUAL_AFTER_CLOSE) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-lime">Save as Draft</button>
    </form>
</div>
@endsection
