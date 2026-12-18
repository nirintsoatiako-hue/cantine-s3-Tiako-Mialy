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

        $montant = $repas * $prixCouvert;                                           
        if ($ecart >= 2 && $ecart <= 4) { $montant += intdiv($montant * 10, 100); } 
        if ($repas >= 100) { $montant -= intdiv($montant * 10, 100); }              

        return intdiv($montant + 99, 100) * 100;                                    
    }
}