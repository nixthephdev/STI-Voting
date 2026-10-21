<?php

namespace App\Actions;

use App\Enums\ElectionStatus;
use App\Models\AuditLog;
use App\Models\Election;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every status transition goes through here: row-locked, validated and audited.
 */
class ChangeElectionStatus
{
    public function schedule(Election $election): Election
    {
        return $this->transition($election, 'schedule', function (Election $e) {
            $this->assertFrom($e, [ElectionStatus::Draft]);
            $this->assertReady($e);
            if ($e->ends_at->isPast()) {
                $this->fail('The end date is already in the past.');
            }
            $e->status = ElectionStatus::Scheduled;
        });
    }

    public function open(Election $election): Election
    {
        return $this->transition($election, 'open', function (Election $e) {
            $this->assertFrom($e, [ElectionStatus::Draft, ElectionStatus::Scheduled]);
            $this->assertReady($e);
            if ($e->ends_at->isPast()) {
                $this->fail('The end date is already in the past. Edit the schedule first.');
            }
            if ($e->starts_at->isFuture()) {
                $e->starts_at = now();
            }
            $e->status = ElectionStatus::Open;
        });
    }

    public function close(Election $election): Election
    {
        return $this->transition($election, 'close', function (Election $e) {
            $this->assertFrom($e, [ElectionStatus::Open]);
            if ($e->ends_at->isFuture()) {
                $e->ends_at = now();
            }
            $e->status = ElectionStatus::Closed;
        });
    }

    public function publish(Election $election): Election
    {
        return $this->transition($election, 'publish', function (Election $e) {
            $this->assertFrom($e, [ElectionStatus::Closed]);
            $e->status = ElectionStatus::Published;
            $e->results_published_at = now();
        });
    }

    /**
     * Run by `elections:sync-status` every minute. Returns the number of elections changed.
     */
    public function sync(): int
    {
        $changed = 0;

        $due = Election::query()
            ->where(fn ($q) => $q->where('status', ElectionStatus::Scheduled)->where('starts_at', '<=', now()))
            ->orWhere(fn ($q) => $q->where('status', ElectionStatus::Open)->where('ends_at', '<=', now()))
            ->get();

        foreach ($due as $election) {
            $this->transition($election, 'sync', function (Election $e) use (&$changed) {
                $next = match (true) {
                    $e->status === ElectionStatus::Scheduled && $e->ends_at->isPast() => ElectionStatus::Closed,
                    $e->status === ElectionStatus::Scheduled && $e->starts_at->lte(now()) => ElectionStatus::Open,
                    $e->status === ElectionStatus::Open && $e->ends_at->lte(now()) => ElectionStatus::Closed,
                    default => null,
                };
                if ($next) {
                    $e->status = $next;
                    $changed++;
                }
            });
        }

        return $changed;
    }

    private function transition(Election $election, string $action, callable $apply): Election
    {
        return DB::transaction(function () use ($election, $action, $apply) {
            $locked = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            $apply($locked);

            if ($locked->isDirty()) {
                $locked->save();
                AuditLog::record("election.{$action}", $locked, ['from' => $from->value, 'to' => $locked->status->value]);
            }

            return $election->setRawAttributes($locked->getAttributes(), true);
        });
    }

    private function assertFrom(Election $election, array $allowed): void
    {
        if (! in_array($election->status, $allowed, true)) {
            $this->fail("This action is not allowed while the election is {$election->status->value}.");
        }
    }

    private function assertReady(Election $election): void
    {
        $positions = $election->positions()->withCount('candidates')->get();

        if ($positions->isEmpty() || $positions->contains(fn ($p) => $p->candidates_count === 0)) {
            $this->fail('Add at least one position, and at least one candidate for every position, first.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
