# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| ANDRIAMAHEFARIVO Tiako Nirintsoa | | 4736 | nirintsoatiako-hue|
| RANRIAMAHAZOMANANA Harivelo Sarobidy Mialy| | 5084 | harivelomialy22-beep |

Adresse du dépôt public : 

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

- `src/Dates.php` : outils de dates (existence, écart signé, liste des jours). Aucune lecture de l'horloge : la date du jour vient du formulaire (`date_jour`).
- `src/Validation.php` : R1 et R2. `src/Disponibilite.php` : R3, R4 et B1. `src/Prix.php` : R5 à R7 (`montant()`) et le palier de R8.
- `public/index.php` : routes `POST /reserver` (contrôles dans l'ordre R1, R2, R3, R4, B1 grâce à `??` : le premier refus s'affiche seul) et `POST /annuler/@id`.
- Tout est en entiers ; arrondi à la centaine supérieure avec `intdiv($montant + 99, 100) * 100`.
- Requêtes préparées partout. Les jeux d'essai N1, N2 et B1 ont été rejoués par script sur une base neuve (47 cas conformes).

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur se contournent : on peut modifier la page, envoyer une requête à la main (curl, outil de développement) ou utiliser un navigateur qui ne les applique pas. Le serveur reçoit toujours du texte et ne doit jamais faire confiance au client. Seule la validation en PHP garantit que la base ne reçoit pas de données fausses.
2. La règle est appliquée dans la requête de `Disponibilite::couvertsReserves()` : `WHERE statut = 'confirmee'`. Si on l'oubliait, une réservation annulée continuerait à occuper des places : Mme Hanta verrait des jours « complets » alors que la cuisine est libre (cas N1-22 : 80 + 40 refusé à tort) et perdrait des clients.
3. Avec un ordre fixe, le résultat est prévisible et identique pour tout le monde, et on sait quel message s'affiche. Exemple : couverts « 0 » et début le 2026-03-03 violent R1 et R3 ; c'est R1 qui s'affiche, parce qu'il est vérifié en premier. Cela évite aussi de faire des calculs (dates, disponibilité) sur des valeurs qui ne sont pas valides.

### Niveau 2

1. En PHP, `0.1 + 0.2 == 0.3` donne `false` : les nombres à virgule sont stockés en binaire et 0,1 ou 0,2 n'ont pas de représentation exacte, donc la somme vaut environ 0,30000000000000004. Pour de l'argent, ces petites erreurs s'accumulent et faussent les totaux ou les comparaisons. Les entiers (Ariary) sont exacts.
2. Si on supprimait la ligne, on perdrait par exemple le montant d'origine de la réservation et la date d'annulation (aussi le montant remboursé, le client concerné et la date de réservation). On ne pourrait plus justifier un remboursement ni compter les annulations ; le statut `annulee` garde l'historique.
3. Avec la date en paramètre, les tests donnent toujours le même résultat quel que soit le jour où on les passe (reproductibilité), et on peut tester les cas limites (début dans 2 jours, 7 jours avant, réservation déjà commencée) en changeant simplement la date, sans attendre ni modifier l'horloge du serveur.

