<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DoorStyle: string implements HasLabel
{
    case Solid = 'solid';
    case Framed = 'framed';
    case Glass = 'glass';

    public function getLabel(): string
    {
        return __('admin.door_styles.'.$this->value);
    }
}
