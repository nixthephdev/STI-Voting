<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Candidate extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['election_id', 'position_id', 'partylist_id', 'name', 'course', 'year_level', 'photo_path', 'platform', 'sort_order'];

    protected function casts(): array
    {
        return [
            'year_level' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function partylist(): BelongsTo
    {
        return $this->belongsTo(Partylist::class);
    }

    public function ballotVotes(): HasMany
    {
        return $this->hasMany(BallotVote::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
    }

    public function courseYear(): string
    {
        $year = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'][$this->year_level] ?? null;

        return trim($this->course.($year ? " - {$year} Year" : ''), ' -');
    }
}
