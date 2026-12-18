<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');


Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        
        'type' => 'succes',       
        'saisie' => [],           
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


Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $d = Flight::request()->data->getData();

    $client = trim((string) ($d['client'] ?? ''));
    $menu = (string) ($d['menu'] ?? '');
    $couverts = (string) ($d['couverts'] ?? '');
    $debut = (string) ($d['date_debut'] ?? '');
    $fin = (string) ($d['date_fin'] ?? '');

    $dateJour = (string) ($d['date_jour'] ?? '');



    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :date_reservation)"
    );
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => (int) $couverts,
        ':debut' => $debut,
        ':fin' => $fin,
        ':date_reservation' => $dateJour,
    ]);

    afficher('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée.', 'succes', [], $dateJour);
});

Flight::start();