@php($badgeClass = match ($status) {
    'draft' => 'badge-draft',
    'scheduled' => 'badge-scheduled',
    'open' => 'badge-open',
    'closed' => 'badge-closed',
    default => 'badge-draft',
})
<span class="badge {{ $badgeClass }}">{{ ucfirst($status) }}</span>
