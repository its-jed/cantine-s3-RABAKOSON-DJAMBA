# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | RABAKOSON Jedidia Harentsoa | ETU004895 | its-jed |
| Étudiant B | DJAMBA Joshua | ETU004704 | djambajoshua |

Adresse du dépôt public : 
https://github.com/its-jed/cantine-s3-RABAKOSON-DJAMBA.git 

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

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)
Les regles du niveau 1 se trouvent dans la route /reserver pour qu'ils s'executent avant de faire l'insert et apres rediriger vers accueil. Les difficultes encontrees sont: flight n'affiche pas d'erreur si on ajoute pas une ligne flight.debug dans index, verifier le contenu des dates plus complique que ce que l'on pense, probleme de syntaxe dans flight.

---

## Réponses aux questions de réflexion

### Niveau 1

1. Car ces champs peuvent etre contournes en inserant directement des valeurs dans via le terminal du navigateur.
2. 
3. On verifie les regles dans un ordre fixe pour pouvoir que si la derniere erreur s'affiche, l'utilisateur le corrige et ainsi si une autre erreur a occure avant, elle apparaitre, et ainsi de suite, pour pouvoir corriger les erreurs dans l'ordre.
ex :
| client vide ; menu classique ; couverts « abc » ; du « 2026-04-10 » au « 2026-04-10 » |
L'erreur de couvert s'affiche. Apres correction de celle-ci, l'erreur de client s'affiche
   

### Niveau 2

1. 
2. 
3. 
