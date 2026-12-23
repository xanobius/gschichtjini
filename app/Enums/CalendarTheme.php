<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CalendarTheme: string implements HasLabel
{
    case Classic = 'classic';
    case WinterNight = 'winter-night';
    case Minimal = 'minimal';

    public function getLabel(): string
    {
        return __('admin.themes.'.$this->value);
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'intro' => null,
            'shuffle' => $this !== self::Minimal,
            ...match ($this) {
                self::Classic => [
                    'background' => '#7a1626', 'door' => '#b3263a', 'accent' => '#f2c14e', 'text' => '#fff6e5',
                    'font' => CalendarFont::Festive->value, 'door_style' => DoorStyle::Framed->value,
                ],
                self::WinterNight => [
                    'background' => '#0c1a3a', 'door' => '#1d3b6f', 'accent' => '#9fe3f5', 'text' => '#eef6ff',
                    'font' => CalendarFont::Fraunces->value, 'door_style' => DoorStyle::Glass->value,
                ],
                self::Minimal => [
                    'background' => '#e6ede7', 'door' => '#ffffff', 'accent' => '#1f5c45', 'text' => '#16291f',
                    'font' => CalendarFont::Bricolage->value, 'door_style' => DoorStyle::Solid->value,
                ],
            },
        ];
    }
}
