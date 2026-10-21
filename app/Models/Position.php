<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['election_id', 'name', 'max_selections', 'sort_order', 'allow_abstain'];

    protected function casts(): array
    {
        return [
            'max_selections' => 'integer',
            'sort_order' => 'integer',
            'allow_abstain' => 'boolean',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class)->orderBy('sort_order')->orderBy('id');
    }

    public function ballotVotes(): HasMany
    {
        return $this->hasMany(BallotVote::class);
    }
}
