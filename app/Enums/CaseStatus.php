<?php

namespace App\Enums;

enum CaseStatus: string
{
    case New = 'new';
    case Assigned = 'assigned';
    case Contacted = 'contacted';
    case PromiseToPay = 'promise_to_pay';
    case PartialPayment = 'partial_payment';
    case Paid = 'paid';
    case LegalAction = 'legal_action';
    case Enforcement = 'enforcement';
    case ClosedUnrecoverable = 'closed_unrecoverable';
    case ClosedWithdrawn = 'closed_withdrawn';

    public function label(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
