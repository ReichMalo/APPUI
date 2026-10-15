<?php

namespace App\Enum;

enum Contrainte: string
{
    case SANS_JAVASCRIPT = 'Sans JavaScript';
    case UNE_SEULE_COULEUR = 'Une seule couleur';
    case TRENTE_LIGNES_CSS_MAX = '30 lignes de CSS max';
    case ANIMATION_OBLIGATOIRE = 'Animation obligatoire';
    case MOBILE_FIRST = 'Mobile first';
    case AUCUNE_IMAGE = 'Aucune image';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
