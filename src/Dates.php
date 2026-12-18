<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Outils sur les dates AAAA-MM-JJ. Aucune lecture de l'horloge du serveur.
 */
final class Dates
{
    /** Vrai si le texte est une date AAAA-MM-JJ qui existe vraiment (2026-02-30 : faux). */
    public static function valide(string $texte): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return $d !== false && $d->format('Y-m-d') === $texte;
    }

    /** Nombre de jours de $a à $b (négatif si $b est avant $a). */
    public static function ecart(string $a, string $b): int
    {
        return (int) (new DateTime($a))->diff(new DateTime($b))->format('%r%a');
    }

    /** Liste des jours (AAAA-MM-JJ) de $debut à $fin, bornes comprises. */
    public static function jours(string $debut, string $fin): array
    {
        $jours = [];
        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);
        while ($jour <= $dernier) {
            $jours[] = $jour->format('Y-m-d');
            $jour->modify('+1 day');
        }

        return $jours;
    }
}
