<?php

namespace App\Enums;

enum ReversalStatus: string
{
    case NotRequired = 'not_required';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
