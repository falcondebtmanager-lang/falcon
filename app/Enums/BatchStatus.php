<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Uploaded = 'uploaded';
    case Scanning = 'scanning';
    case Rejected = 'rejected';
    case AwaitingManualReview = 'awaiting_manual_review'; // PDFs
    case Parsing = 'parsing';
    case AwaitingMapping = 'awaiting_mapping';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Importing = 'importing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingManualReview => 'Awaiting Manual Review',
            self::AwaitingMapping => 'Awaiting Mapping',
            self::AwaitingConfirmation => 'Awaiting Confirmation',
            default => ucfirst($this->value),
        };
    }
}
