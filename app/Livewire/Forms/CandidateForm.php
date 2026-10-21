<?php

namespace App\Livewire\Forms;

use App\Actions\StoreUploadedImage;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class CandidateForm extends Form
{
    public ?Candidate $candidate = null;

    public ?int $position_id = null;

    public ?int $partylist_id = null;

    public string $name = '';

    public string $course = '';

    public ?int $year_level = null;

    public string $platform = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public function rulesFor(Election $election): array
    {
        return [
            'position_id' => ['required', Rule::exists('positions', 'id')->where('election_id', $election->id)],
            'partylist_id' => ['nullable', Rule::exists('partylists', 'id')->where('election_id', $election->id)],
            'name' => ['required', 'string', 'max:255'],
            'course' => ['nullable', Rule::in(User::COURSES)],
            'year_level' => ['nullable', 'integer', 'between:1,4'],
            'platform' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', ...StoreUploadedImage::RULES],
        ];
    }

    public function setCandidate(Candidate $candidate): void
    {
        $this->candidate = $candidate;
        $this->position_id = $candidate->position_id;
        $this->partylist_id = $candidate->partylist_id;
        $this->name = $candidate->name;
        $this->course = (string) $candidate->course;
        $this->year_level = $candidate->year_level;
        $this->platform = (string) $candidate->platform;
        $this->photo = null;
    }

    public function save(Election $election): Candidate
    {
        $data = $this->validate($this->rulesFor($election));
        unset($data['photo']);
        $data['course'] = $data['course'] ?: null;

        if ($this->photo) {
            $data['photo_path'] = app(StoreUploadedImage::class)->handle($this->photo, 'candidates', 400, $this->candidate?->photo_path);
        }

        if ($this->candidate) {
            $this->candidate->update($data);

            return $this->candidate;
        }

        return $election->candidates()->create($data + [
            'sort_order' => (int) $election->candidates()->where('position_id', $data['position_id'])->max('sort_order') + 1,
        ]);
    }
}
