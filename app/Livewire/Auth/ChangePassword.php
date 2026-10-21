<?php

namespace App\Livewire\Auth;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Change password')]
class ChangePassword extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed', 'different:current_password'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $user = Auth::user();
        $user->forceFill([
            'password' => Hash::make($this->password),
            'must_change_password' => false,
        ])->save();

        AuditLog::record('auth.password_changed', $user);

        session()->flash('status', 'Your password has been changed.');
        $this->redirect(route('home'));
    }

    public function render()
    {
        return view('livewire.auth.change-password', [
            'forced' => Auth::user()->must_change_password,
        ]);
    }
}
