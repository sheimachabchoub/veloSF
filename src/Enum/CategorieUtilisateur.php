<?php

namespace App\Enum;

/**
 * Catégorie d'un utilisateur (colonne utilisateur.categorie).
 * Le rôle Symfony est calculé à partir de cette catégorie.
 */
enum CategorieUtilisateur: string
{
    case ABONNE = 'ABONNE';
    case OCCASIONNEL = 'OCCASIONNEL';
    case RESPONSABLE = 'RESPONSABLE';
    case TECHNICIEN = 'TECHNICIEN';
    case TECHNICIEN_SPECIALISTE = 'TECHNICIEN_SPECIALISTE';

    public function role(): string
    {
        return 'ROLE_'.$this->value;
    }

    public function libelle(): string
    {
        return match ($this) {
            self::ABONNE => 'Abonné',
            self::OCCASIONNEL => 'Occasionnel',
            self::RESPONSABLE => 'Responsable',
            self::TECHNICIEN => 'Technicien',
            self::TECHNICIEN_SPECIALISTE => 'Technicien spécialiste',
        };
    }

    /** @return list<string> */
    public static function valeurs(): array
    {
        return array_map(static fn (self $c) => $c->value, self::cases());
    }
}
