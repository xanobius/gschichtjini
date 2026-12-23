<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Every font here is bundled in resources/css/calendar.css, nothing is loaded from third parties. */
enum CalendarFont: string implements HasLabel
{
    case Festive = 'festive';
    case Fraunces = 'fraunces';
    case Bricolage = 'bricolage';
    case Nunito = 'nunito';

    public function getLabel(): string
    {
        return match ($this) {
            self::Festive => 'Mountains of Christmas',
            self::Fraunces => 'Fraunces',
            self::Bricolage => 'Bricolage Grotesque',
            self::Nunito => 'Nunito',
        };
    }

    public function family(): string
    {
        return match ($this) {
            self::Festive => "'Mountains of Christmas', serif",
            self::Fraunces => "'Fraunces Variable', serif",
            self::Bricolage => "'Bricolage Grotesque Variable', sans-serif",
            self::Nunito => "'Nunito Variable', sans-serif",
        };
    }
}
