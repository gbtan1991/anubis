<section class="space-y-4" wire:poll.60s.visible>
    <flux:heading level="2">{{ __('Uptime status') }}</flux:heading>
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (\App\Models\Asset::STATUSES as $status => $label)
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <dt>{{ __($label) }}</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ $statuses->get($status, 0) }}</dd>
            </div>
        @endforeach
    </dl>
</section>
