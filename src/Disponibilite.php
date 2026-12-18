<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R3 (délai de préparation), R4 (disponibilité) et B1 (pas de chevauchement du même client).
 */
final class Disponibilite
{
    public const CAPACITE_JOUR = 120;
    public const DELAI_MIN = 2;

    /** R3 : le premier jour tombe au moins 2 jours après la date du jour. */
    public static function delai(string $dateJour, string $debut): ?string
    {
        if (Dates::ecart($dateJour, $debut) < self::DELAI_MIN) {
            return 'R3 : le premier jour doit tomber au moins ' . self::DELAI_MIN . ' jours après la date du jour.';
        }

        return null;
    }

    /** Couverts déjà réservés un jour donné (réservations confirmées seulement). */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour2"
        );
        $stmt->execute([':jour' => $jour, ':jour2' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** R4 : chaque jour de la période, déjà réservés + demandés <= 120. */
    public static function capacite(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        foreach (Dates::jours($debut, $fin) as $jour) {
            if (self::couvertsReserves($pdo, $jour) + $couverts > self::CAPACITE_JOUR) {
                return "R4 : plus assez de places le $jour (maximum " . self::CAPACITE_JOUR . ' couverts par jour).';
            }
        }

        return null;
    }

    /** B1 : un même client (casse ignorée) n'a pas deux réservations confirmées qui se chevauchent. */
    public static function chevauchement(PDO $pdo, string $client, string $debut, string $fin): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE statut = 'confirmee' AND LOWER(client) = :client
               AND date_debut <= :fin AND date_fin >= :debut"
        );
        $stmt->execute([':client' => mb_strtolower(trim($client)), ':fin' => $fin, ':debut' => $debut]);

        if ((int) $stmt->fetchColumn() > 0) {
            return 'B1 : ce client a déjà une réservation confirmée qui chevauche cette période.';
        }

        return null;
    }
}
