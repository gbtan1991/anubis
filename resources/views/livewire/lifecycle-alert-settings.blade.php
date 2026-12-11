<section class="mx-auto max-w-xl space-y-6">
    <flux:heading size="xl" level="1">{{ __('Lifecycle alert settings') }}</flux:heading>

    <form wire:submit="save" class="space-y-5">
        <flux:checkbox wire:model="enabled" :label="__('Send lifecycle alerts by email')" />
        <flux:textarea wire:model="recipientList" :label="__('Recipients')" :description="__('Enter up to 20 email addresses separated by commas or new lines.')" />
        <flux:button type="submit" variant="primary">{{ __('Save settings') }}</flux:button>
        <flux:button :href="route('dashboard')" wire:navigate>{{ __('Back to dashboard') }}</flux:button>
    </form>
</section>
