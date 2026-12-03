@props(['event', 'height' => 'h-40', 'fill' => false])
@php
    $bg = match ($event->theme) {
        'pink' => 'from-[#ff4fa3] to-[#ff7dbb]',
        'navy' => 'from-[#0a1128] to-[#1f3a68]',
        default => 'from-[#0a9ee0] to-[#5cc8f2]',
    };
@endphp
<div {{ $attributes->class(['overflow-hidden bg-gradient-to-br', $bg, $fill ? 'absolute inset-0' : 'relative '.$height]) }}>
    <img src="{{ asset('img/illus/cloud.webp') }}" alt="" width="220" height="120" loading="lazy" class="drift absolute -top-6 right-4 w-40 opacity-80" aria-hidden="true">
    <img src="{{ asset('img/illus/cloud.webp') }}" alt="" width="220" height="120" loading="lazy" class="drift absolute -bottom-10 left-1/3 w-44 opacity-60" style="animation-delay:-5s" aria-hidden="true">
    <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" loading="lazy" decoding="async"
         @class(['float absolute right-3 bottom-0 w-auto drop-shadow-lg', 'h-[88%]' => ! $fill, 'hidden h-[80%] max-h-56 sm:block lg:right-72' => $fill])>
</div>
