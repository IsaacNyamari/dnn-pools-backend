@props(['tone' => 'zinc', 'dot' => true])

@php
    $tones = [
        'green' => 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/25 dark:text-emerald-300',
        'cyan' => 'bg-cyan-500/10 text-cyan-700 ring-cyan-500/25 dark:text-cyan-300',
        'blue' => 'bg-blue-500/10 text-blue-700 ring-blue-500/25 dark:text-blue-300',
        'red' => 'bg-rose-500/10 text-rose-700 ring-rose-500/25 dark:text-rose-300',
        'amber' => 'bg-amber-500/10 text-amber-700 ring-amber-500/25 dark:text-amber-300',
        'zinc' => 'bg-zinc-500/10 text-zinc-600 ring-zinc-500/20 dark:text-zinc-300',
    ];
    $dots = ['green' => 'bg-emerald-500', 'cyan' => 'bg-cyan-500', 'blue' => 'bg-blue-500', 'red' => 'bg-rose-500', 'amber' => 'bg-amber-500', 'zinc' => 'bg-zinc-400'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset', $tones[$tone] ?? $tones['zinc']]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dots[$tone] ?? $dots['zinc'] }}"></span>
    @endif
    {{ $slot }}
</span>
