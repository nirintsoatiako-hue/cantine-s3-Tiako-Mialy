<?php

declare(strict_types=1);

namespace App;

/**
 * R5, R6, R7 (calcul du montant) et R8 (remboursement). Entiers seulement, en Ariary.
 */
final class Prix
{
    /**
     * Ordre : base, majoration express, remise grand groupe, arrondi.
     *
     * @param int $prixCouvert prix d'un couvert
     * @param int $couverts    couverts par jour
     * @param int $jours       nombre de jours de la réservation
     * @param int $ecart       jours entre la date du jour et le premier jour
     */
    public static function montant(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;

        // R5 : base, puis +10 % si l'écart est de 2 à 4 jours
        $montant = $repas * $prixCouvert;
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : -10 % si 100 repas ou plus
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : centaine d'Ariary supérieure
        return intdiv($montant + 99, 100) * 100;
    }

    /** R8 : pourcentage remboursé selon l'écart ; null si l'annulation est refusée (écart négatif). */
    public static function pourcentageRemboursement(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }
}
