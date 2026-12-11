<x-layouts::app :title="__('Dashboard')">
    <section class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
                <flux:subheading>{{ $workspace->name }}</flux:subheading>
            </div>
            <flux:button :href="route('assets.index')" wire:navigate>{{ __('Manage assets') }}</flux:button>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <dt>{{ __('Total assets') }}</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ $total }}</dd>
            </div>
            @foreach (\App\Models\Asset::TYPES as $type => $label)
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <dt>{{ __($label) }}</dt>
                    <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ $counts->get($type, 0) }}</dd>
                </div>
            @endforeach
        </dl>
        <livewire:uptime-summary />
        <livewire:lifecycle-summary />
    </section>
</x-layouts::app>
