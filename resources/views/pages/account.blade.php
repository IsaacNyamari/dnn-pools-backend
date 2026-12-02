<x-layouts::app :title="__('Your account')">
    @php($hasInstitution = auth()->user()->activeInstitutionMemberships()->exists())

    <x-page-header :eyebrow="__('Welcome')" :title="__('Hello, :name', ['name' => \Illuminate\Support\Str::of(auth()->user()->name)->before(' ')->value()])" :subtitle="__('Your account is ready.')" icon="hand-raised" />

    <div class="grid max-w-4xl gap-5 lg:grid-cols-5">
        <section class="brand-panel rise relative overflow-hidden rounded-[1.75rem] p-7 text-white lg:col-span-3">
            <img src="{{ asset('logo.svg') }}" alt="" class="pointer-events-none absolute -end-10 -top-10 size-56 opacity-15">
            <div class="relative">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-white/10 text-cyan-300 ring-1 ring-white/10">
                    <flux:icon :name="$hasInstitution ? 'device-phone-mobile' : 'lock-closed'" variant="outline" class="size-7" />
                </span>

                @if ($hasInstitution)
                    <h2 class="mt-5 text-2xl font-bold tracking-tight">{{ __('Use the mobile app') }}</h2>
                    <p class="mt-2 max-w-md text-zinc-300">{{ __('Your account is for the mobile app: sign in there to start games. There is no web dashboard for attendants.') }}</p>
                @else
                    <h2 class="mt-5 text-2xl font-bold tracking-tight">{{ __('No institution yet') }}</h2>
                    <p class="mt-2 max-w-md text-zinc-300">{{ __('Your account has no active institution. Ask your director or the platform administrator for access.') }}</p>
                @endif
            </div>
        </section>

        <x-card :title="__('Your account')" :subtitle="__('Change your password or turn on two-factor sign-in.')" :delay="80" class="lg:col-span-2">
            <flux:button :href="route('profile.edit')" icon="cog-6-tooth" variant="primary" wire:navigate class="w-full">{{ __('Settings') }}</flux:button>
        </x-card>
    </div>
</x-layouts::app>
