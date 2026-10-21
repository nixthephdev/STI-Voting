<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Proof that a student voted in an election. Never linked to a ballot.
 */
class ElectionVoter extends Model
{
    public $timestamps = false;

    protected $fillable = ['election_id', 'user_id', 'voted_at', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['voted_at' => 'datetime'];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
