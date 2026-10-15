<?php

namespace App\Enum;

enum Style: string
{
    case NEON = 'Néon';
    case MINIMALISTE = 'Minimaliste';
    case BRUTALISTE = 'Brutaliste';
    case GLASSMORPHISM = 'Glassmorphism';
    case RETRO_8BIT = 'Rétro 8-bit';
    case PASTEL = 'Pastel';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
