@php
    $value = $trackingStatus instanceof \App\Enums\TrackingStatus
        ? $trackingStatus
        : (\App\Enums\TrackingStatus::tryFrom((string) $trackingStatus) ?? \App\Enums\TrackingStatus::Pending);
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $value->badgeTone() }}">
    {{ $short ?? false ? $value->shortLabel() : $value->label() }}
</span>
