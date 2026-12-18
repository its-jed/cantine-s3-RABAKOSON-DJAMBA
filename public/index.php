<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Functions.php';

use App\Database;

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

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $client = trim($donnees['client'] ?? '');
    $menu = $donnees['menu'] ?? '';
    $couverts = $donnees['couverts'] ?? '';
    $date_debut = $donnees['date_debut'] ?? '';
    $date_fin = $donnees['date_fin'] ?? '';
    $date_jour = $donnees['date_jour'] ?? '';

    $message = null;
    $type = 'success';

    // R1
    if (strlen($client) < 1 || strlen($client) > 40) {
        $message = ' R1 : Nom Invalide ';
        $type = 'erreur';
    }

    if (filter_var($couverts, FILTER_VALIDATE_INT) === false || (int)$couverts < 1 || (int)$couverts > 50) {
        $message = ' R1 : Couvert Invalide ';
        $type = 'erreur';
    }

    $stmt = $pdo->prepare("SELECT code FROM menus WHERE code = :code");
    $stmt->execute([':code' => $menu]);
    $ligne = $stmt->fetch();

    if (!$ligne) {
        $message = ' R1 : Menu inconnu ';
        $type = 'erreur';
    }

    // R2
    $d1 = DateTime::createFromFormat('!Y-m-d', $date_debut);
    $d2 = DateTime::createFromFormat('!Y-m-d', $date_fin);

    $debutValide = $d1 !== false && $d1->format('Y-m-d') === $date_debut;
    $finValide = $d2 !== false && $d2->format('Y-m-d') === $date_fin;

    if (!$debutValide || !$finValide) {
        $message = 'R2 : Date invalide';
        $type = 'erreur';
    } else {
        $ecart = (int) $d1->diff($d2)->format('%r%a');

        if ($ecart < 0) {
            $message = 'R2 : La date de fin est avant la date de debut';
            $type = 'erreur';
        } elseif ($ecart + 1 > 5) {
            $message = 'R2 : La durée maximale est de 5 jours';
            $type = 'erreur';
        }
    }

    // T3 check for date intime 

    $a = new DateTime($date_debut);
    $b = new DateTime($date_jour);
    $diff = (int) $b->diff($a)->format('%r%a');

    if ($diff < 2) {
        $message = "R3 : Trop tard";
        $type = "erreur";
    }

    $sqlDailyMeals = "SELECT COALESCE(SUM(couverts),0) FROM reservations WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour";

    $available = true;
    $mealAvailStmt = $pdo->prepare($sqlDailyMeals);

    $tempDay = new DateTime($date_debut);
    $last_day = new DateTime($date_fin);

    while ($tempDay <= $last_day) {
        if (!$available) {
            break;
        }
        $dayString = $tempDay->format('Y-m-d');
        $mealAvailStmt->execute([
            ':jour' => $dayString
        ]);

        $nbMeals = $mealAvailStmt->fetchColumn();
        $total = $couverts + $nbMeals;

        if ($total > 120) {
            $message = "R4 : Too Many meals";
            $type = "erreur";
            $available = false;
        }

        $tempDay->modify('+1 day');
    }

    if ($message == null) {
        $sql = "INSERT INTO reservations 
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
            VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)";

        $stmtMenu = $pdo->prepare("SELECT prix FROM menus WHERE code = :menu");
        $stmtMenu->execute([
            ':menu' => $menu
        ]);

        $foodPrice = $stmtMenu->fetchColumn();

        $total = calculatTotal($couverts, $date_debut, $date_fin, $date_jour, $foodPrice); 


        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => $couverts,
            ':date_debut' => $date_debut,
            ':date_fin' => $date_fin,
            ':montant' => $total,
            ':statut' => 'confirmee',
            ':date_reservation' => $date_jour
        ]);
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,        // texte affiché en haut de page
        'type' => $type,       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});


Flight::route('POST /annuler/@id', function () {
    $date_jour = $_POST['date_jour'];
    $pdo = Database::connexion();

    $stmt = $pdo->prepare("SELECT date_debut FROM reservations WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $date_debut = $stmt->fetchColumn();

    $d1 = new DateTime($date_jour);
    $d2 = new DateTime($date_debut);
    $ecart = (int) $d1->diff($d2)->format('%r%a');

    $message = '';


    if($ecart < 0) {
        $message = " R8 : Reservation en cours ";
    } else {
        if($ecart >= 7) {
            $remboursement = 100;
        } elseif($ecart >= 3) {
            $remboursement = 50;
        } else {
            $remboursement = 0;
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,        // texte affiché en haut de page
        'type' => $type,       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::set('flight.debug', true);

Flight::start();
