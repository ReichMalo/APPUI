<?php

namespace App\Enum;

enum BattleStatus: string
{
    case WAITING  = 'waiting';
    case THEME    = 'theme';
    case SUBMIT   = 'submit';
    case VOTING   = 'voting';
    case FINISHED = 'finished';

    /**
     * Retourne le nom de la route Symfony associée à cette étape de la battle.
     */
    public function route(): string
    {
        return match ($this) {
            self::WAITING  => 'app_battle_room',
            self::THEME    => 'app_battle_theme',
            self::SUBMIT   => 'app_battle_submit',
            self::VOTING   => 'app_battle_vote',
            self::FINISHED => 'app_battle_results',
        };
    }
}
