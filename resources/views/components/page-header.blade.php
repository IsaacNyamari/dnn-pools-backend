@props(['title', 'subtitle' => null, 'eyebrow' => null, 'icon' => null])

<div {{ $attributes->class('rise flex flex-wrap items-end justify-between gap-4') }}>
    <div class="flex min-w-0 items-center gap-4">
        @if ($icon)
            <span class="brand-gradient flex size-12 shrink-0 sm:size-14 items-center justify-center rounded-2xl text-white shadow-lg shadow-cyan-500/25">
                <flux:icon :name="$icon" variant="outline" class="size-7" />
            </span>
        @endif
        <div class="min-w-0">
            @if ($eyebrow)
                <p class="brand-gradient-text text-xs font-bold uppercase tracking-[0.2em]">{{ $eyebrow }}</p>
            @endif
            <h1 class="break-words text-2xl font-bold tracking-tight text-zinc-900 sm:text-3xl dark:text-white">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
