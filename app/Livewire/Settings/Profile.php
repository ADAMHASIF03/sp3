<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Profile extends Component
{
   public string $name = '';
    public string $email = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name  = $user->name ?? '';
        $this->email = $user->email ?? '';
    }

    /** Only admins own their profile data; everyone else comes from BTM's import. */
    public function canEdit(): bool
    {
        return Auth::user()->role === 'Admin';
    }

    public function updateProfileInformation(): void
    {
        abort_unless($this->canEdit(), 403);

        $user = Auth::user();

        $validated = $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ]);

        $user->fill($validated);
        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function render()
    {
        return view('livewire.settings.profile');
    }
}
