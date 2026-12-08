@php
    $cls = match ($status) {
        'success' => 'badge-ok',
        'rejected', 'no_sql' => 'badge-warn',
        'exec_error', 'ai_error' => 'badge-bad',
        default => 'badge-mute',
    };
@endphp
<span class="badge {{ $cls }}">{{ $label }}</span>
