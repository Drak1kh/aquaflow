<x-layouts::app title="My Account">
<section class="client-page w-full min-w-0">
@include('partials.settings-heading')
<x-pages::settings.layout heading="My Account" subheading="Your registered water account information. Contact your provider to correct official account details.">
<div class="space-y-6">
<dl class="grid gap-4 sm:grid-cols-2">
@foreach (['Account number' => $consumer->account_number, 'Registered name' => $consumer->name, 'Contact number' => $consumer->phone ?: 'Not provided', 'Email address' => auth()->user()->email, 'Service address' => $consumer->address, 'Water provider' => $provider->name, 'Portal account status' => $consumer->is_active ? 'Active' : 'Inactive', 'Registered since' => $consumer->created_at->format('M d, Y')] as $label => $value)
<div class="min-w-0 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900"><dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $label }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
@endforeach
</dl>
<flux:button :href="route('portal.settings')">Update contact information</flux:button>
</div>
</x-pages::settings.layout>
</section>
</x-layouts::app>
