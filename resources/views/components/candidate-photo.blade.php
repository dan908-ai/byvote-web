@props(['candidate', 'sizes' => '(min-width: 1024px) 260px, 50vw', 'eager' => false])
@if ($candidate->photo)
    <img src="{{ $candidate->photoUrl() }}" alt="Foto {{ $candidate->name }}" width="306" height="450"
         loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if($eager) fetchpriority="high" @endif
         {{ $attributes->merge(['class' => 'size-full object-cover']) }}>
@else
    @php
        $palette = ['bg-blue text-white', 'bg-yellow text-navy', 'bg-pink text-white', 'bg-navy text-yellow'];
        $tone = $palette[$candidate->number % count($palette)];
        $words = preg_split('/\s+/', preg_replace('/^Tim\s+/i', '', $candidate->name));
    @endphp
    <div {{ $attributes->merge(['class' => "grid size-full place-items-center $tone"]) }} role="img" aria-label="Logo {{ $candidate->name }}">
        <span class="text-5xl font-extrabold tracking-tight">{{ mb_strtoupper(mb_substr($words[0], 0, 2)) }}</span>
    </div>
@endif
