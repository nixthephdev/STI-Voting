<?php

namespace App\Models;

use App\Enums\ElectionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'starts_at', 'ends_at', 'status', 'results_published_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'results_published_at' => 'datetime',
            'status' => ElectionStatus::class,
        ];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class)->orderBy('sort_order')->orderBy('id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function partylists(): HasMany
    {
        return $this->hasMany(Partylist::class)->orderBy('name');
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function voters(): HasMany
    {
        return $this->hasMany(ElectionVoter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Students can vote only while status is open AND now() is inside the window. */
    public function isVotingOpen(): bool
    {
        return $this->status === ElectionStatus::Open
            && now()->between($this->starts_at, $this->ends_at);
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isPublished(): bool
    {
        return $this->status === ElectionStatus::Published;
    }
}
