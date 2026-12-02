@props(['title' => null, 'subtitle' => null, 'delay' => 0, 'flush' => false])

<section {{ $attributes->class(['surface rise rounded-[1.75rem]', 'p-5 sm:p-6' => ! $flush]) }} style="animation-delay: {{ (int) $delay }}ms">
    @if ($title || isset($action))
        <header @class(['mb-4 flex flex-wrap items-start justify-between gap-3', 'px-5 pt-5 sm:px-6 sm:pt-6' => $flush])>
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold tracking-tight text-zinc-900 dark:text-white">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($action)
                <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
