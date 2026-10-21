<?php

namespace App\Enums;

enum ElectionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Open = 'open';
    case Closed = 'closed';
    case Published = 'published';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-700',
            self::Scheduled => 'bg-blue-100 text-sti-blue',
            self::Open => 'bg-green-100 text-green-800',
            self::Closed => 'bg-red-100 text-red-700',
            self::Published => 'bg-sti-yellow/30 text-sti-navy',
        };
    }

    /** Positions, candidates and partylists may only change before voting starts. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Scheduled], true);
    }
}
