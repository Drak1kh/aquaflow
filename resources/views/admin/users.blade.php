<x-layouts::app :title="__('User management')">
    <div class="flex w-full min-w-0 flex-col gap-7">
        <x-page-header :title="__('User management')" :description="__('Create accounts, assign roles, and control access.')">
            <x-slot:actions>
                <flux:modal.trigger name="create-user-account">
                    <flux:button variant="primary" icon="plus">{{ __('Create user account') }}</flux:button>
                </flux:modal.trigger>
            </x-slot:actions>
        </x-page-header>

        <flux:modal name="create-user-account" :show="$errors->any() && old('_form') === 'create-user'" class="w-full max-w-2xl">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="_form" value="create-user">

                <div>
                    <flux:heading level="2" size="lg">{{ __('Create user account') }}</flux:heading>
                    <flux:text class="mt-2">{{ __('Assign a role and provide a temporary password. The user will change it after signing in.') }}</flux:text>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input placeholder="Enter the full name" name="name" :value="old('name')" :label="__('Full name')" required />
                    <flux:input placeholder="e.g. account@example.com" name="email" type="email" :value="old('email')" :label="__('Email address')" required />
                    <flux:select name="role" :label="__('Role')" required>
                        <option value="">{{ __('Choose a role') }}</option>
                        @foreach (\App\UserRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select name="water_provider_id" label="Provider for provider accounts">
                        <option value="">Choose a provider</option>
                        @foreach ($providers as $provider)<option value="{{ $provider->id }}" @selected(old('water_provider_id') == $provider->id)>{{ $provider->name }}</option>@endforeach
                    </flux:select>
                    <flux:select name="consumer_id" :label="__('Consumer record for portal users')" class="sm:col-span-2">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($consumers as $consumer)
                            <option value="{{ $consumer->id }}" @selected(old('consumer_id') == $consumer->id)>{{ $consumer->name }} · {{ $consumer->account_number }} · {{ $consumer->waterProvider->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:input placeholder="At least 12 characters" name="password" type="password" :label="__('Temporary password')" required autocomplete="new-password" />
                    <flux:input placeholder="Re-enter the temporary password" name="password_confirmation" type="password" :label="__('Confirm temporary password')" required autocomplete="new-password" />
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    <flux:modal.close>
                        <flux:button type="button" variant="ghost">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary">{{ __('Create account') }}</flux:button>
                </div>
            </form>
        </flux:modal>

        <form method="GET" class="flex flex-wrap gap-3">
            <flux:input name="search" :value="request('search')" :placeholder="__('Search name or email')" icon="magnifying-glass" />
            <flux:select name="role" aria-label="{{ __('Filter by role') }}"><option value="">{{ __('All roles') }}</option>
@foreach (\App\UserRole::cases() as $role)<option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
@endforeach</flux:select>
            <flux:button type="submit">{{ __('Filter') }}</flux:button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <table data-mobile-records role="table" class="min-w-full divide-y divide-zinc-200 text-left text-sm dark:divide-zinc-700">
                <thead role="rowgroup" class="bg-brand-surface text-brand-ink dark:bg-zinc-800 dark:text-white"><tr role="row"><th role="columnheader" scope="col" class="px-5 py-3">{{ __('User') }}</th><th role="columnheader" scope="col" class="px-5 py-3">{{ __('Role') }}</th><th role="columnheader" scope="col" class="px-5 py-3">{{ __('Provider') }}</th><th role="columnheader" scope="col" class="px-5 py-3">{{ __('Status') }}</th><th role="columnheader" scope="col" class="px-5 py-3">{{ __('Actions') }}</th></tr></thead>
                <tbody role="rowgroup" class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($users as $user)
                        <tr role="row">
                            <td role="cell" data-card-field="identity" class="px-5 py-4"><span class="mobile-field-label" aria-hidden="true">{{ __('User') }}</span>
                                <a class="font-medium text-brand-primary hover:underline" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                <div class="text-zinc-500">{{ $user->email }}</div>
                            </td>
                            <td role="cell" data-card-field="short" class="px-5 py-4"><span class="mobile-field-label" aria-hidden="true">{{ __('Role') }}</span>{{ $user->role->label() }}</td>
                            <td role="cell" data-card-field="full" class="px-5 py-4"><span class="mobile-field-label" aria-hidden="true">{{ __('Provider') }}</span>{{ $user->waterProvider?->name ?? '—' }}</td>
                            <td role="cell" data-card-field="status" class="px-5 py-4"><span class="mobile-field-label" aria-hidden="true">{{ __('Status') }}</span>
                                <flux:badge :color="$user->is_active ? 'green' : 'zinc'">{{ $user->is_active ? __('Active') : __('Inactive') }}</flux:badge>
                            </td>
                            <td role="cell" data-card-field="actions" class="px-5 py-4"><span class="mobile-field-label" aria-hidden="true">{{ __('Actions') }}</span>
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button icon="ellipsis-vertical" variant="ghost" aria-label="{{ __('User actions') }}" />
                                    <flux:menu>
                                    <flux:modal.trigger :name="'edit-user-'.$user->id">
                                        <flux:menu.item>{{ __('Edit') }}</flux:menu.item>
                                    </flux:modal.trigger>
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <flux:menu.item as="button" type="submit">{{ $user->is_active ? __('Deactivate') : __('Activate') }}</flux:menu.item>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.reset', $user) }}">
                                        @csrf
                                        <flux:menu.item as="button" type="submit">{{ __('Reset password') }}</flux:menu.item>
                                    </form>
                                    </flux:menu>
                                </flux:dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr data-card-empty role="row"><td role="cell" colspan="5" class="px-5 py-10 text-center text-zinc-600 dark:text-zinc-300">{{ __('No users match these filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @foreach ($users as $user)
            @php
                $editingThisUser = old('_form') === 'edit-user-'.$user->id;
                $selectedRole = $editingThisUser ? old('role') : $user->role->value;
                $selectedProvider = $editingThisUser ? old('water_provider_id') : $user->water_provider_id;
                $selectedConsumer = $editingThisUser ? old('consumer_id') : $user->consumer_id;
            @endphp
            <flux:modal :name="'edit-user-'.$user->id" :show="$errors->any() && $editingThisUser" class="w-full max-w-2xl">
                <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit-user-{{ $user->id }}">

                    <div>
                        <flux:heading level="2" size="lg">{{ __('Edit account') }}</flux:heading>
                        <flux:text class="mt-2">{{ $user->name }} · {{ $user->email }}</flux:text>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input placeholder="Enter the full name" name="name" :value="$editingThisUser ? old('name') : $user->name" :label="__('Full name')" required />
                        <flux:input placeholder="e.g. account@example.com" name="email" type="email" :value="$editingThisUser ? old('email') : $user->email" :label="__('Email address')" required />
                        <flux:select name="role" :label="__('Role')" required>
                            @foreach (\App\UserRole::cases() as $role)
                                <option value="{{ $role->value }}" @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select name="water_provider_id" label="Provider for provider accounts">
                            <option value="">Choose a provider</option>
                            @foreach ($providers as $provider)<option value="{{ $provider->id }}" @selected($selectedProvider == $provider->id)>{{ $provider->name }}</option>@endforeach
                        </flux:select>
                        <flux:select name="consumer_id" :label="__('Consumer record for portal users')" class="sm:col-span-2">
                            <option value="">{{ __('None') }}</option>
                            @foreach ($consumers as $consumer)
                                <option value="{{ $consumer->id }}" @selected($selectedConsumer == $consumer->id)>{{ $consumer->name }} · {{ $consumer->account_number }} · {{ $consumer->waterProvider->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2">
                        <flux:modal.close>
                            <flux:button type="button" variant="ghost">{{ __('Cancel') }}</flux:button>
                        </flux:modal.close>
                        <flux:button type="submit" variant="primary">{{ __('Save changes') }}</flux:button>
                    </div>
                </form>
            </flux:modal>
        @endforeach

        {{ $users->links() }}
    </div>
</x-layouts::app>
