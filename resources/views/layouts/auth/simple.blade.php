<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="app-bg min-h-screen text-zinc-900 antialiased dark:text-zinc-100">
        <div class="grid min-h-screen lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
            {{-- Brand panel: hidden on phones, where the form comes first. --}}
            <aside class="brand-panel relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <img src="{{ asset('logo.svg') }}" alt="" class="pointer-events-none absolute -bottom-24 -end-24 size-[34rem] opacity-[0.07]">

                <a href="{{ route('home') }}" class="relative flex items-center gap-4">
                    <x-app-logo-icon class="size-14 drop-shadow-[0_6px_20px_rgb(6_182_212/0.5)]" />
                    <span class="grid leading-tight">
                        <span class="text-lg font-bold tracking-wide">DNN Pool Tables</span>
                        <span class="text-xs font-medium uppercase tracking-[0.22em] text-zinc-400">Tech in entertainment</span>
                    </span>
                </a>

                <div class="relative max-w-xl">
                    <h2 class="text-5xl font-bold leading-[1.08] tracking-tight">
                        {{ __('Every table.') }}<br>
                        <span class="bg-gradient-to-r from-emerald-300 via-cyan-300 to-blue-400 bg-clip-text text-transparent">{{ __('Every game.') }}</span><br>
                        {{ __('One clear view.') }}
                    </h2>
                    <p class="mt-5 max-w-md text-lg text-zinc-300">{{ __('Sign in to follow games, payments and attendants in real time, from any device.') }}</p>

                    <ul class="mt-10 space-y-4">
                        @foreach ([
                            ['chart-bar-square', __('Live takings'), __('Cash and M-Pesa, hour by hour')],
                            ['user-group', __('Your team'), __('Attendants you add can start games at once')],
                            ['shield-check', __('Built to be trusted'), __('Every game is recorded once and never changed')],
                        ] as [$icon, $title, $text])
                            <li class="flex items-center gap-4">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-cyan-300 ring-1 ring-white/10">
                                    <flux:icon :name="$icon" variant="outline" class="size-6" />
                                </span>
                                <span class="leading-snug"><span class="block font-semibold">{{ $title }}</span><span class="text-sm text-zinc-400">{{ $text }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="relative text-sm text-zinc-500">&copy; {{ date('Y') }} DNN Creatives</p>
            </aside>

            <main class="flex items-center justify-center p-5 sm:p-10">
                <div class="w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                        <x-app-logo-icon class="size-12" />
                        <span class="text-lg font-bold tracking-wide">DNN Pool Tables</span>
                    </a>

                    <div class="surface rise flex flex-col gap-6 rounded-[2rem] p-7 sm:p-9">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
