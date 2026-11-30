@props(['heading' => '', 'subheading' => '', 'wide' => false])

<div class="flex items-start max-md:flex-col">
    <div class="w-full pb-4 md:me-10 md:w-[220px]">
        <flux:navlist aria-label="{{ __('Settings') }}">
            <flux:navlist.item :href="route(auth()->user()->role === \App\UserRole::Consumer ? 'portal.settings' : 'profile.edit')" :current="request()->routeIs('portal.settings', 'profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
            @if (auth()->user()->role === \App\UserRole::Consumer)
                <flux:navlist.item :href="route('portal.section', 'connection')" :current="request()->routeIs('portal.section') && request()->route('section') === 'connection'" wire:navigate>{{ __('My Connection') }}</flux:navlist.item>
                <flux:navlist.item :href="route('portal.section', 'account')" :current="request()->routeIs('portal.section') && request()->route('section') === 'account'" wire:navigate>{{ __('My Account') }}</flux:navlist.item>
            @endif
            <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" wire:navigate>{{ __('Security') }}</flux:navlist.item>
            <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
        </flux:navlist>
    </div>

    <flux:separator class="md:hidden" />

    <div class="min-w-0 flex-1 self-stretch max-md:pt-6">
        <flux:heading level="2">{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div @class(['mt-5 w-full', 'max-w-lg' => ! $wide])>
            {{ $slot }}
        </div>
    </div>
</div>
