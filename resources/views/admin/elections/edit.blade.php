@extends('layouts.app')

@section('title', 'Edit Election — CampusVote')

@section('content')
<div class="flex-between" style="margin-bottom: 1rem;">
    <h1>Edit Election Settings</h1>
    <a href="{{ route('admin.elections.show', $election) }}" class="btn btn-cream">Back to Election</a>
</div>

<div class="card">
    <form method="POST" action="{{ route('admin.elections.update', $election) }}" data-loading-submit>
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="title">Election Title</label>
            <input id="title" type="text" name="title" value="{{ old('title', $election->title) }}" required maxlength="160">
        </div>

        <div class="form-group">
            <label for="description">Description / Purpose</label>
            <textarea id="description" name="description" required maxlength="2000">{{ old('description', $election->description) }}</textarea>
        </div>

        <div class="form-group">
            <label for="rules">Election Rules &amp; Instructions (Optional)</label>
            <textarea id="rules" name="rules" maxlength="2000">{{ old('rules', $election->rules) }}</textarea>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="starts_at">Start Time (Asia/Kolkata IST)</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $election->starts_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i')) }}" required>
            </div>

            <div class="form-group">
                <label for="ends_at">End Time (Asia/Kolkata IST)</label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $election->ends_at->copy()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i')) }}" required>
            </div>
        </div>

        <div class="form-group">
            <label for="result_visibility">Result Release Policy</label>
            <select id="result_visibility" name="result_visibility" required>
                @foreach($visibilityOptions as $value => $label)
                    <option value="{{ $value }}" @selected(old('result_visibility', $election->result_visibility) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn-lime">Update Election</button>
    </form>
</div>
@endsection
