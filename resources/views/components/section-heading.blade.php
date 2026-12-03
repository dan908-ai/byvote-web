@props(['eyebrow' => null, 'center' => false])
<div {{ $attributes->class(['max-w-[640px]', 'mx-auto text-center' => $center]) }}>
    @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h2 class="h-section mt-3">{{ $slot }}</h2>
    @isset($lead)<p class="lead mt-4">{{ $lead }}</p>@endisset
</div>
