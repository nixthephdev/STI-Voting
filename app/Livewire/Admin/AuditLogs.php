<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Audit log')]
class AuditLogs extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $action = '';

    #[Url(except: '')]
    public string $search = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('admin');

        return view('livewire.admin.audit-logs', [
            'logs' => AuditLog::with('user:id,name,student_id')
                ->when($this->action, fn ($q) => $q->where('action', $this->action))
                ->when($this->search, fn ($q) => $q->whereHas('user', fn ($q) => $q
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('student_id', 'like', "%{$this->search}%")))
                ->latest('id')
                ->paginate(50),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
