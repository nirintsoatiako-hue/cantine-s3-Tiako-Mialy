<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * R1 et R2 : validation des saisies et des dates.
 * Chaque fonction renvoie null si tout est correct, sinon le message d'erreur.
 */
final class Validation
{
    public const MAX_COUVERTS = 50;
    public const MAX_JOURS = 5;

    /** R1 : nom, couverts par jour, menu. */
    public static function saisies(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $longueur = mb_strlen(trim($client));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        if (preg_match('/^[0-9]+$/', $couverts) !== 1
            || (int) $couverts < 1 || (int) $couverts > self::MAX_COUVERTS) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::MAX_COUVERTS . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** R2 : format, existence, ordre et durée (5 jours au plus) des dates. */
    public static function dates(string $debut, string $fin): ?string
    {
        if (!Dates::valide($debut) || !Dates::valide($fin)) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }
        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if (Dates::ecart($debut, $fin) + 1 > self::MAX_JOURS) {
            return 'R2 : une réservation dure au plus ' . self::MAX_JOURS . ' jours.';
        }

        return null;
    }
}
