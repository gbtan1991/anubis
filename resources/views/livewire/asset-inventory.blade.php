<section class="space-y-6" @if (! $showForm) wire:poll.60s.visible @endif>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Assets') }}</flux:heading>
            <flux:subheading>{{ $workspace->name }}</flux:subheading>
        </div>
        <flux:button wire:click="startCreating" icon="plus" variant="primary">{{ __('Add asset') }}</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="max-w-2xl space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading level="2">{{ $editingAssetId === null ? __('Add asset') : __('Edit asset') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Name')" maxlength="255" required />
                <flux:select wire:model="type" :label="__('Type')">
                    @foreach (\App\Models\Asset::TYPES as $value => $label)
                        <flux:select.option :value="$value">{{ __($label) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="endpoint" :label="__('URL or hostname')" maxlength="2048" required />
                <flux:input wire:model="environment" :label="__('Environment')" maxlength="80" />
            </div>
            <flux:textarea wire:model="notes" :label="__('Notes')" maxlength="5000" />
            <flux:checkbox wire:model="monitorEnabled" :label="__('Enable uptime monitoring')" :description="__('For websites and services with a public HTTP or HTTPS URL.')" />
            <flux:input type="date" wire:model="domainExpiresAt" :label="__('Domain expiry date (UTC)')" />
            <flux:input type="date" wire:model="hostingRenewsAt" :label="__('Hosting renewal date (UTC)')" />
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ __('Save asset') }}</flux:button>
                <flux:button type="button" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <ul class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @forelse ($assets as $asset)
            <li wire:key="asset-{{ $asset->id }}" class="flex flex-wrap items-start justify-between gap-4 p-5">
                <div class="min-w-0 flex-1 basis-56">
                    <flux:heading level="2" class="break-words">{{ $asset->name }}</flux:heading>
                    <flux:text class="break-all">{{ $asset->endpoint }}</flux:text>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <flux:badge size="sm">{{ __(\App\Models\Asset::TYPES[$asset->type]) }}</flux:badge>
                        @if ($asset->environment !== null)
                            <flux:badge size="sm">{{ $asset->environment }}</flux:badge>
                        @endif
                        <flux:badge size="sm">{{ __(\App\Models\Asset::STATUSES[$asset->status]) }}</flux:badge>
                        @foreach (\App\Lifecycle\WatchKind::cases() as $kind)
                            @php
                                $deadline = $kind->deadline($asset);
                                $threshold = $deadline ? \App\Lifecycle\LifecycleThresholds::for($deadline, now()) : null;
                            @endphp
                            @if ($deadline)
                                <flux:badge size="sm" :color="$threshold === 'expired' ? 'red' : ($threshold ? 'amber' : 'zinc')">
                                    {{ $kind->label() }} {{ $deadline->format($kind === \App\Lifecycle\WatchKind::Tls ? 'Y-m-d H:i' : 'Y-m-d') }} UTC
                                    @if ($threshold)
                                        · {{ $threshold === 'expired' ? __('Expired') : __('Within :window', ['window' => $threshold]) }}
                                    @endif
                                </flux:badge>
                            @elseif ($kind === \App\Lifecycle\WatchKind::Tls && $asset->monitor_enabled && str_starts_with(strtolower($asset->endpoint), 'https://'))
                                <flux:badge size="sm">{{ __('TLS expiry unknown') }}</flux:badge>
                            @endif
                        @endforeach
                    </div>
                    @if ($asset->last_checked_at !== null)
                        <flux:text class="mt-2">{{ __('Last checked :time', ['time' => $asset->last_checked_at->diffForHumans()]) }}</flux:text>
                    @elseif ($asset->monitor_enabled)
                        <flux:text class="mt-2">{{ __('Waiting for first check') }}</flux:text>
                    @endif
                    @if ($asset->notes !== null)
                        <flux:text class="mt-2 whitespace-pre-wrap break-words">{{ $asset->notes }}</flux:text>
                    @endif
                </div>
                <div class="flex gap-2">
                    <flux:button size="sm" wire:click="edit({{ $asset->id }})" :aria-label="__('Edit :name', ['name' => $asset->name])">{{ __('Edit') }}</flux:button>
                    <flux:button size="sm" variant="danger" wire:click="delete({{ $asset->id }})" wire:confirm="{{ __('Delete this asset?') }}" :aria-label="__('Delete :name', ['name' => $asset->name])">{{ __('Delete') }}</flux:button>
                </div>
            </li>
        @empty
            <li class="p-5"><flux:text>{{ __('No assets in this workspace yet.') }}</flux:text></li>
        @endforelse
    </ul>
    {{ $assets->links() }}
</section>
