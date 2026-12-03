<?php

namespace App\Enums;

enum TrackingStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Found = 'found';
    case Unreachable = 'unreachable';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Tracking',
            self::InProgress => 'Tracking in Progress',
            self::Found => 'Found / Located',
            self::Unreachable => 'Unreachable',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Found => 'Found',
            self::Unreachable => 'Unreachable',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::InProgress => 'bg-sky-100 text-sky-800',
            self::Found => 'bg-emerald-100 text-emerald-800',
            self::Unreachable => 'bg-rose-100 text-rose-800',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
