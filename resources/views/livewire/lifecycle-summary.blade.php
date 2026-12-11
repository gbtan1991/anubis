<section class="grid gap-4 lg:grid-cols-2" wire:poll.60s.visible>
    <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:heading size="lg">{{ __('Active lifecycle alerts') }}</flux:heading>
            @can('updateAlertSettings', $workspace)
                <flux:button size="sm" :href="route('lifecycle-alerts.edit')" wire:navigate>{{ __('Email settings') }}</flux:button>
            @endcan
        </div>

        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($alerts as $alert)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3" wire:key="alert-{{ $alert->id }}">
                    <div>
                        <p class="font-medium">{{ $alert->asset->name }}</p>
                        <flux:text>{{ \App\Lifecycle\WatchKind::from($alert->watch_kind)->label() }} · {{ $alert->deadline->format('Y-m-d H:i') }} UTC</flux:text>
                        <flux:badge size="sm" :color="$alert->threshold_key === 'expired' ? 'red' : 'amber'">{{ $alert->threshold_key === 'expired' ? __('Expired') : __('Within :window', ['window' => $alert->threshold_key]) }}</flux:badge>
                    </div>
                    @can('acknowledge', $alert)
                        <flux:button size="sm" wire:click="acknowledge({{ $alert->id }})">{{ __('Acknowledge') }}</flux:button>
                    @endcan
                </li>
            @empty
                <li><flux:text>{{ __('No active lifecycle alerts.') }}</flux:text></li>
            @endforelse
        </ul>

        {{ $alerts->links() }}
    </div>

    <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
        <flux:heading size="lg">{{ __('Upcoming renewals') }}</flux:heading>
        <ul class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse ($renewals as $renewal)
                <li class="py-3">
                    <p class="font-medium">{{ $renewal['asset'] }}</p>
                    <flux:text>{{ $renewal['kind']->label() }} · {{ $renewal['deadline']->format('Y-m-d H:i') }} UTC</flux:text>
                </li>
            @empty
                <li><flux:text>{{ __('No renewals within the warning window.') }}</flux:text></li>
            @endforelse
        </ul>
    </div>
</section>
