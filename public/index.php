<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Dates;
use App\Validation;
use App\Disponibilite;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});


/** Réaffiche la page avec un message (mêmes variables que GET /). */
function afficher(string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// T1 : lecture du formulaire et enregistrement (montant = 0 pour l'instant).
// Les contrôles R1 à R4 seront ajoutés par T2 et T3 ; le prix arrivera au niveau 2.
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $d = Flight::request()->data->getData();

    $client = (string) ($d['client'] ?? '');
    $menu = (string) ($d['menu'] ?? '');
    $couverts = (string) ($d['couverts'] ?? '');
    $debut = (string) ($d['date_debut'] ?? '');
    $fin = (string) ($d['date_fin'] ?? '');
    // La date du jour vient du formulaire : jamais de date() ni de time().
    $dateJour = (string) ($d['date_jour'] ?? '');

    $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $couverts,
               'date_debut' => $debut, 'date_fin' => $fin];

    // T2 : R1 puis R2 ; le premier refus s'affiche seul et n'enregistre rien.
    // TODO T3 : R3 et R4, à ajouter après R2.
     $erreur = Validation::saisies($pdo, $client, $couverts, $menu)
        ?? Validation::dates($debut, $fin)
        ?? Disponibilite::delai($dateJour, $debut)
        ?? Disponibilite::capacite($pdo, $debut, $fin, (int) $couverts)
        ?? Disponibilite::chevauchement($pdo, $client, $debut, $fin);

    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :date_reservation)"
    );
    $stmt->execute([
        ':client' => trim($client),
        ':menu' => $menu,
        ':couverts' => (int) $couverts,
        ':debut' => $debut,
        ':fin' => $fin,
        ':date_reservation' => $dateJour,
    ]);

    afficher('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée.', 'succes', [], $dateJour);
});

Flight::start();