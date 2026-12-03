@props(['candidate', 'eager' => false, 'thumb' => false])
@if ($candidate->photo)
    <img src="{{ $thumb ? asset('img/people/thumb/'.$candidate->photo) : $candidate->photoUrl() }}" alt="Foto {{ $candidate->name }}" width="{{ $thumb ? 96 : 306 }}" height="{{ $thumb ? 96 : 450 }}"
         loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if($eager) fetchpriority="high" @endif
         {{ $attributes->merge(['class' => 'size-full object-cover']) }}>
@else
    @php
        $palette = ['bg-blue text-white', 'bg-yellow text-navy', 'bg-pink text-white', 'bg-navy text-yellow'];
        $tone = $palette[$candidate->number % count($palette)];
        $words = preg_split('/\s+/', preg_replace('/^Tim\s+/i', '', $candidate->name));
    @endphp
    <div {{ $attributes->merge(['class' => "grid size-full place-items-center $tone"]) }} role="img" aria-label="Logo {{ $candidate->name }}">
        <span @class(['font-extrabold tracking-tight', 'text-5xl' => ! $thumb])>{{ mb_strtoupper(mb_substr($words[0], 0, 2)) }}</span>
    </div>
@endif
