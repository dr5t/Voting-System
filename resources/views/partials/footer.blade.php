@php($istNow = now('Asia/Kolkata'))
<footer class="footer">
    <div class="footer-clock" aria-label="Current time in Asia/Kolkata">
        <time class="footer-clock-time" data-clock-time datetime="{{ $istNow->format('Y-m-d\TH:i:sP') }}">
            {{ $istNow->format('h:i:s A') }} IST
        </time>
        <time class="footer-clock-date" data-clock-date datetime="{{ $istNow->format('Y-m-d') }}">
            {{ $istNow->format('D, d M Y') }}
        </time>
    </div>
</footer>
