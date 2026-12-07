@php($istNow = now('Asia/Kolkata'))
<div class="top-clock" aria-label="Current time in Asia/Kolkata">
    <span class="top-clock-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"></circle>
            <polyline points="12 7 12 12 15.5 14"></polyline>
        </svg>
    </span>
    <div class="top-clock-text">
        <div class="top-clock-row">
            <time class="top-clock-time" data-clock-time datetime="{{ $istNow->format('Y-m-d\TH:i:sP') }}">{{ $istNow->format('h:i:s A') }}</time>
            <span class="top-clock-tz">IST</span>
        </div>
        <time class="top-clock-date" data-clock-date datetime="{{ $istNow->format('Y-m-d') }}">{{ $istNow->format('D, d M Y') }}</time>
    </div>
</div>
