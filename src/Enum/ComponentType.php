<?php

namespace App\Enum;

enum ComponentType: string
{
    case BOUTON = 'Bouton';
    case CARTE_PRODUIT = 'Carte produit';
    case FORMULAIRE_CONNEXION = 'Formulaire de connexion';
    case BARRE_NAVIGATION = 'Barre de navigation';
    case TOGGLE = 'Toggle';
    case LOADER = 'Loader';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
