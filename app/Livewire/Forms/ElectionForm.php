<?php

namespace App\Livewire\Forms;

use App\Models\Election;
use Livewire\Form;

class ElectionForm extends Form
{
    public ?Election $election = null;

    public string $title = '';

    public string $description = '';

    public string $starts_at = '';

    public string $ends_at = '';

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    public function setElection(Election $election): void
    {
        $this->election = $election;
        $this->title = $election->title;
        $this->description = (string) $election->description;
        $this->starts_at = $election->starts_at->format('Y-m-d\TH:i');
        $this->ends_at = $election->ends_at->format('Y-m-d\TH:i');
    }

    public function save(): Election
    {
        $data = $this->validate();

        if ($this->election) {
            $this->election->update($data);

            return $this->election;
        }

        return Election::create($data + ['created_by' => auth()->id()]);
    }
}
