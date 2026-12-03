@props(['user' => null, 'name' => null, 'src' => null, 'size' => 32])
@php
    $label = $name ?? ($user?->publicName() ?? 'Pendukung');
    $img = $src ?? (($user && ! $user->hide_name && $user->avatar) ? asset('img/people/thumb/'.$user->avatar) : null);
    $parts = preg_split('/\s+/', trim($label));
    $initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    $anon = $label === 'Pendukung rahasia';
@endphp
<span {{ $attributes->merge(['class' => 'avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px">
    @if ($img)
        <img src="{{ $img }}" alt="" width="{{ $size }}" height="{{ $size }}" loading="lazy" decoding="async">
    @elseif ($anon)
        <x-icon name="eye-off" :size="$size > 36 ? 18 : 14" />
    @else
        {{ $initials }}
    @endif
</span>
