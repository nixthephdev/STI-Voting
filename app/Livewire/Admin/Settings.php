<?php

namespace App\Livewire\Admin;

use App\Actions\StoreUploadedImage;
use App\Models\AuditLog;
use App\Support\Settings as SiteSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
#[Title('Settings')]
class Settings extends Component
{
    use WithFileUploads;

    public string $school_name = '';

    public string $campus = '';

    public $logo = null;

    public function mount(): void
    {
        $this->school_name = SiteSettings::get('school_name');
        $this->campus = SiteSettings::get('campus');
    }

    public function save(StoreUploadedImage $images): void
    {
        $this->authorize('admin');
        $data = $this->validate([
            'school_name' => ['required', 'string', 'max:100'],
            'campus' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', ...StoreUploadedImage::RULES],
        ]);

        $values = ['school_name' => $data['school_name'], 'campus' => $data['campus']];
        if ($this->logo) {
            $values['logo_path'] = $images->logo($this->logo, 'branding', SiteSettings::get('logo_path'));
            $this->logo = null;
        }

        SiteSettings::set($values);
        AuditLog::record('settings.updated', null, array_keys($values));
        $this->dispatch('notify', message: 'Settings saved.');
    }

    public function removeLogo(): void
    {
        $this->authorize('admin');
        if ($path = SiteSettings::get('logo_path')) {
            Storage::disk('public')->delete($path);
        }
        SiteSettings::set(['logo_path' => null]);
        AuditLog::record('settings.logo_removed');
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'logoUrl' => SiteSettings::logoUrl(),
            'hasOverride' => (bool) SiteSettings::get('logo_path'),
        ]);
    }
}
