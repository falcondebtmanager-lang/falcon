<?php

namespace App\Enums;

enum CaseStage: string
{
    case Soft = 'soft';
    case Legal = 'legal';
    case Hard = 'hard';
    case Closed = 'closed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
