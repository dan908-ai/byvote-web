@props(['event', 'height' => 'h-40', 'fill' => false])
@php
    $bg = match ($event->theme) {
        'pink' => 'from-[#ff4fa3] to-[#ff7dbb]',
        'navy' => 'from-[#0a1128] to-[#1f3a68]',
        default => 'from-[#0a9ee0] to-[#5cc8f2]',
    };
@endphp
<div {{ $attributes->class(['overflow-hidden bg-gradient-to-br', $bg, $fill ? 'absolute inset-0' : 'relative '.$height]) }}>
    <span class="absolute -top-10 right-6 size-48 rounded-full bg-white/10" aria-hidden="true"></span>
    <span class="absolute -bottom-16 -left-10 size-40 rounded-full bg-white/10" aria-hidden="true"></span>
    <img src="{{ asset('img/illus/ballot-box.webp') }}" alt="" width="237" height="233" loading="lazy" decoding="async"
         @class(['absolute right-3 bottom-0 w-auto drop-shadow-lg', 'h-[88%]' => ! $fill, 'hidden h-[80%] max-h-56 sm:block lg:right-72' => $fill])>
</div>
