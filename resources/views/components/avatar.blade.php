@props(['name'])

@php
    // The same person always gets the same colour, picked from the logo's ring.
    $gradients = [
        'from-emerald-400 to-cyan-500',
        'from-cyan-400 to-blue-500',
        'from-blue-400 to-indigo-500',
        'from-emerald-400 to-teal-500',
        'from-teal-400 to-sky-500',
    ];
    $gradient = $gradients[crc32((string) $name) % count($gradients)];
    $initials = \Illuminate\Support\Str::of((string) $name)->trim()->explode(' ')->filter()->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->values();
    $text = $initials->count() > 1 ? $initials->first().$initials->last() : ($initials->first() ?? '?');
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br text-xs font-bold text-white shadow-inner ring-2 ring-white/20', $gradient]) }} aria-hidden="true">{{ $text }}</span>
