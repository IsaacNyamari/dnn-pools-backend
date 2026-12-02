@props(['href', 'icon', 'active' => false])

<a href="{{ $href }}" wire:navigate @class([
    'group relative flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-medium transition',
    'bg-white/10 text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.10)]' => $active,
    'text-zinc-400 hover:bg-white/5 hover:text-white' => ! $active,
]) @if ($active) aria-current="page" @endif>
    @if ($active)
        <span class="brand-gradient absolute -start-5 top-1/2 h-6 w-1.5 -translate-y-1/2 rounded-e-full"></span>
    @endif

    <span @class([
        'flex size-9 shrink-0 items-center justify-center rounded-xl transition',
        'brand-gradient text-white shadow-lg shadow-emerald-500/25' => $active,
        'bg-white/5 text-zinc-400 group-hover:text-white' => ! $active,
    ])>
        <flux:icon :name="$icon" variant="outline" class="size-5" />
    </span>
    <span class="truncate">{{ $slot }}</span>
</a>
