<?php

namespace App\Enum;

/**
 * État d'un vélo (colonne velo.etat).
 */
enum EtatVelo: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case LOUE = 'LOUE';
    case A_REPARER = 'A_REPARER';
    case HORS_SERVICE = 'HORS_SERVICE';

    public function libelle(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'Disponible',
            self::LOUE => 'Loué',
            self::A_REPARER => 'À réparer',
            self::HORS_SERVICE => 'Hors service',
        };
    }

    /** Classe CSS du badge (vert = positif, orange = alerte). */
    public function badge(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'badge--positif',
            self::LOUE => 'badge--info',
            self::A_REPARER => 'badge--alerte',
            self::HORS_SERVICE => 'badge--desactive',
        };
    }
}
