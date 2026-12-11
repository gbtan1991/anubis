<?php

namespace App\Livewire;

use App\Actions\ResolveActiveWorkspace;
use App\Models\User;
use App\Models\Workspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Lifecycle alert settings')]
class LifecycleAlertSettings extends Component
{
    public bool $enabled = false;

    public string $recipientList = '';

    public function mount(): void
    {
        $workspace = $this->workspace();
        $this->enabled = $workspace->lifecycle_email_enabled;
        $this->recipientList = implode("\n", $workspace->lifecycle_recipients ?? []);
    }

    public function save(): void
    {
        $workspace = $this->workspace();
        $this->validate(['recipientList' => ['string', 'max:6000']]);

        $addresses = preg_split('/[\s,]+/', strtolower($this->recipientList), flags: PREG_SPLIT_NO_EMPTY);
        $recipients = array_values(array_unique($addresses ?: []));
        $validator = Validator::make(['recipients' => $recipients], [
            'recipients' => [$this->enabled ? 'required' : 'present', 'array', 'max:20'],
            'recipients.*' => ['email:rfc', 'max:254'],
        ]);

        if ($validator->fails()) {
            $this->addError('recipientList', $validator->errors()->first());

            return;
        }

        $workspace->update([
            'lifecycle_email_enabled' => $this->enabled,
            'lifecycle_recipients' => $recipients,
        ]);
        $this->recipientList = implode("\n", $recipients);
        Flux::toast(variant: 'success', text: __('Lifecycle alert settings saved.'));
    }

    public function render(): View
    {
        $this->workspace();

        return view('livewire.lifecycle-alert-settings');
    }

    private function workspace(): Workspace
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        $workspace = app(ResolveActiveWorkspace::class)->for($user);
        Gate::authorize('updateAlertSettings', $workspace);

        return $workspace;
    }
}
