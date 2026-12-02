{{--
    A month in which each day is shaded by how many games it had. $counts: ['2026-11-26' => 14, ...].
    With $href, every day links to that day's games: it is called with the date.
--}}
@props(['month', 'counts' => [], 'today', 'href' => null])

@php
    $first = $month->startOfMonth();
    $lead = $first->dayOfWeekIso - 1; // Monday first: ISO weekdays start at 1 for Monday
    $days = $first->daysInMonth;
    $max = max(1, ...(array_values($counts) ?: [0]));
@endphp

<div {{ $attributes }}>
    <div class="mb-2 grid grid-cols-7 gap-1 text-center text-[0.7rem] font-semibold uppercase tracking-wide text-zinc-400">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)
            <span>{{ $name }}</span>
        @endforeach
    </div>

    <div class="grid grid-cols-7 gap-1">
        @for ($blank = 0; $blank < $lead; $blank++)
            <span></span>
        @endfor

        @for ($day = 1; $day <= $days; $day++)
            @php
                $date = $first->day($day)->toDateString();
                $games = $counts[$date] ?? 0;
                $future = $date > $today;
                $alpha = $games > 0 ? 0.18 + 0.82 * ($games / $max) : 0;
                $tag = $href && ! $future ? 'a' : 'span';
            @endphp
            <{{ $tag }} @if ($tag === 'a') href="{{ $href($date) }}" wire:navigate @endif
                title="{{ $first->day($day)->format('D, d M') }}: {{ trans_choice('{0} no games|{1} 1 game|[2,*] :count games', $games, ['count' => $games]) }}"
                @class([
                    'relative flex aspect-square items-center justify-center rounded-xl text-xs font-semibold tabular-nums transition',
                    'text-zinc-300 dark:text-zinc-700' => $future,
                    'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/5' => ! $future && $games === 0,
                    'text-white hover:scale-110' => $games > 0 && $alpha > 0.5,
                    'text-emerald-800 hover:scale-110 dark:text-emerald-100' => $games > 0 && $alpha <= 0.5,
                    'ring-2 ring-brand-cyan ring-offset-2 ring-offset-white dark:ring-offset-zinc-900' => $date === $today,
                ])
                @if ($games > 0) style="background: rgb(16 185 129 / {{ round($alpha, 2) }})" @endif>
                {{ $day }}
            </{{ $tag }}>
        @endfor
    </div>

    <div class="mt-4 flex items-center justify-end gap-1.5 text-xs text-zinc-400">
        {{ __('Fewer') }}
        @foreach ([0.18, 0.4, 0.6, 0.8, 1] as $step)
            <span class="size-3.5 rounded-md" style="background: rgb(16 185 129 / {{ $step }})"></span>
        @endforeach
        {{ __('More') }}
    </div>
</div>
