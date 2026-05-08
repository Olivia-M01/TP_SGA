# Rapport de réalisation - SGA

## 1. Présentation du projet

Le projet SGA, pour Système de Gestion des Auditoires et des Horaires, est une application web développée en PHP. Elle permet de gérer les salles, les promotions, les cours, les réservations et la génération d'un planning d'occupation des auditoires.

L'application fonctionne sans base de données relationnelle. Les informations sont stockées dans des fichiers JSON situés dans le dossier `SGA/data`. Ce choix rend le projet simple à installer, facile à tester localement avec Laragon, et adapté à une application académique ou à une première version fonctionnelle.

## 2. Analyse des besoins

### 2.1 Besoins fonctionnels

L'application doit permettre à un utilisateur authentifié de :

- se connecter avec un rôle défini ;
- valider son accès avec un code d'authentification ;
- consulter un tableau de bord récapitulatif ;
- gérer les salles disponibles ;
- gérer les promotions et leurs effectifs ;
- gérer les cours, leur volume horaire, leur type et leur promotion associée ;
- générer automatiquement un planning ;
- vider le planning existant ;
- effectuer une réservation manuelle ;
- empêcher les conflits de salle et de groupe ;
- se déconnecter proprement.

### 2.2 Besoins non fonctionnels

Le système doit aussi répondre à plusieurs contraintes :

- interface simple et lisible ;
- accès protégé aux pages internes ;
- stockage persistant des données ;
- validation des formulaires côté serveur ;
- séparation minimale entre logique métier, données et affichage ;
- fonctionnement local sous Laragon ;
- code suffisamment clair pour être maintenu et expliqué.

## 3. Structure des fichiers

La structure principale du projet est la suivante :

```text
gestion/
├── index.php
├── RAPPORT_SGA.md
└── SGA/
    ├── admin.php
    ├── fonctions.php
    ├── index.php
    ├── login.php
    ├── logout.php
    ├── planning.php
    ├── reservation.php
    ├── style.css
    ├── verification.php
    └── data/
        ├── cours.json
        ├── options.json
        ├── planning.json
        ├── promotions.json
        └── salles.json
```

Le fichier `index.php` à la racine sert de point d'entrée et redirige vers la page de connexion de l'application.

## 4. Rôle des fichiers principaux

### `SGA/login.php`

Ce fichier gère la connexion en deux étapes.

La première étape demande les informations personnelles et le rôle de l'utilisateur. Les rôles autorisés sont définis directement dans le code :

```php
$utilisateurs_autorises = [
    'admin' => 'admin123',
    'utilisateur' => 'user123',
];
```

La deuxième étape demande le code d'authentification et le mot de passe correspondant au rôle choisi. Une fois la vérification réussie, la session reçoit la variable `authentifie`, ce qui permet d'accéder aux autres pages.

### `SGA/logout.php`

Ce fichier détruit la session courante avec `session_destroy()` puis redirige l'utilisateur vers `login.php`.

### `SGA/index.php`

Il s'agit du tableau de bord. Il affiche le nombre de salles, promotions, cours, options et affectations présentes dans le planning. Cette page charge les données grâce aux fonctions définies dans `fonctions.php`.

### `SGA/admin.php`

Cette page permet d'administrer les entités principales :

- salles ;
- promotions ;
- cours.

Elle permet l'ajout, la modification et la suppression des données. Les données modifiées sont sauvegardées dans les fichiers JSON correspondants.

### `SGA/planning.php`

Cette page permet de générer automatiquement le planning ou de le vider. La génération automatique repose sur la fonction `generer_planning()` définie dans `fonctions.php`.

### `SGA/reservation.php`

Cette page gère les réservations manuelles. Avant d'enregistrer une affectation, elle vérifie :

- que tous les champs sont remplis ;
- que l'heure de début est inférieure à l'heure de fin ;
- que le groupe existe ;
- que la salle a une capacité suffisante ;
- que la salle n'est pas déjà occupée ;
- que le groupe n'a pas déjà un autre cours au même moment.

### `SGA/fonctions.php`

Ce fichier centralise la logique métier. Il contient notamment :

- la lecture et l'écriture JSON ;
- le chargement des salles, promotions, cours, options et planning ;
- les vérifications de disponibilité ;
- le calcul des groupes concernés par un cours ;
- la génération automatique du planning ;
- l'affichage HTML du planning.

## 5. Modèle de données

Les données sont organisées en fichiers JSON.

### Salles

Chaque salle possède :

- un identifiant ;
- une désignation ;
- une capacité.

Exemple :

```json
{
  "id": 1,
  "designation": "Auditoire A",
  "capacite": 120
}
```

### Promotions

Chaque promotion possède :

- un identifiant ;
- un libellé ;
- un effectif.

### Cours

Chaque cours possède :

- un identifiant ;
- un intitulé ;
- un volume horaire ;
- un type ;
- une promotion associée.

Le type peut être `tronc commun` ou `option`.

### Options

Les options permettent de représenter des sous-groupes liés à une promotion. Elles possèdent un effectif distinct, ce qui permet de réserver des salles plus adaptées.

### Planning

Le planning contient les affectations générées ou réservées manuellement. Chaque affectation contient :

- le jour ;
- l'heure de début ;
- l'heure de fin ;
- la salle ;
- le cours ;
- le groupe.

## 6. Choix de conception

### 6.1 Utilisation de PHP procédural

Le projet utilise une approche PHP procédurale. Ce choix est adapté à la taille de l'application : les pages restent simples, les traitements sont visibles, et les fonctions communes sont regroupées dans `fonctions.php`.

### 6.2 Stockage JSON

Le stockage JSON a été retenu pour éviter la complexité d'une base de données. Chaque fichier représente une entité métier. Cette solution est suffisante pour un projet local, une démonstration ou un prototype fonctionnel.

### 6.3 Sessions PHP

Les sessions permettent de garder l'état d'authentification. Toutes les pages sensibles vérifient la présence de :

```php
$_SESSION['authentifie'] === true
```

Si cette condition n'est pas remplie, l'utilisateur est redirigé vers la page de connexion.

### 6.4 Authentification en deux étapes

L'authentification a été pensée en deux étapes :

1. saisie des informations personnelles et du rôle ;
2. saisie du code de vérification et du mot de passe.

Les codes de test alternent entre `1234`, `5678` et `9012`. Pour éviter que le même code se répète toujours après une nouvelle session, l'index du prochain code est enregistré dans un fichier :

```text
SGA/data/auth_code_index.txt
```

Cette correction permet de conserver l'alternance même après une déconnexion ou une nouvelle session.

### 6.5 Validation des conflits

La logique de réservation vérifie deux conflits principaux :

- une salle ne peut pas accueillir deux cours sur le même créneau ;
- un groupe ne peut pas suivre deux cours au même moment.

Ces contrôles sont réalisés par les fonctions `salle_disponible()` et `creneau_libre_groupe()`.

## 7. Logique de génération du planning

La fonction `generer_planning()` construit automatiquement les affectations.

Le fonctionnement général est le suivant :

1. charger les salles, promotions, cours et options ;
2. trier les salles par capacité croissante ;
3. parcourir les cours ;
4. déterminer les groupes concernés par chaque cours ;
5. parcourir les jours et les créneaux disponibles ;
6. chercher une salle avec une capacité suffisante ;
7. vérifier que la salle et le groupe sont libres ;
8. ajouter l'affectation au planning.

Le tri des salles par capacité croissante permet de privilégier les salles les plus adaptées, au lieu d'utiliser systématiquement les plus grandes.

## 8. Travail corrigé sur l'authentification

Un problème empêchait la connexion avec le compte utilisateur malgré le mot de passe `user123`.

La cause était dans le formulaire de l'étape 2 de `login.php` : le champ destiné au code de vérification était mal intégré dans le HTML. Le serveur attendait une donnée appelée `code_verification`, mais le champ correspondant n'était pas correctement rendu.

La correction a consisté à :

- rétablir un champ propre avec `name="code_verification"` ;
- fermer correctement le bloc HTML qui affiche les instructions ;
- conserver la vérification du mot de passe `user123` pour le rôle `utilisateur` ;
- rendre l'alternance du code persistante avec `auth_code_index.txt`.

Un autre problème a été corrigé dans `verification.php`. La page redirigeait vers `login.php`, mais le fichier contenait ensuite du HTML sans fermeture PHP. Une balise `?>` a été ajoutée afin d'éviter une erreur de syntaxe.

## 9. Sécurité et limites

Le projet contient déjà plusieurs bonnes pratiques :

- protection des pages internes par session ;
- échappement HTML avec `htmlspecialchars()` sur plusieurs affichages ;
- validation des champs obligatoires ;
- contrôle des conflits de réservation ;
- séparation des fonctions communes.

Cependant, pour une version de production, plusieurs améliorations seraient nécessaires :

- stocker les utilisateurs dans une base de données ;
- hasher les mots de passe avec `password_hash()` ;
- remplacer les codes de test par de vrais codes temporaires ;
- ajouter une expiration du code d'authentification ;
- protéger les formulaires avec des jetons CSRF ;
- mieux gérer les droits entre administrateur et utilisateur simple ;
- éviter d'afficher les mots de passe dans l'interface.

## 10. Captures d'écran à insérer

Les captures suivantes sont recommandées pour finaliser le rapport visuel. Elles peuvent être placées dans un dossier `SGA/captures`.

### Capture 1 - Page de connexion, étape 1

Fichier conseillé :

```text
SGA/captures/01-connexion-etape-1.png
```

Description : formulaire de saisie du prénom, du nom, de l'email et du rôle.

### Capture 2 - Page de connexion, étape 2

Fichier conseillé :

```text
SGA/captures/02-connexion-etape-2.png
```

Description : affichage du code d'authentification et saisie du mot de passe.

### Capture 3 - Tableau de bord

Fichier conseillé :

```text
SGA/captures/03-tableau-de-bord.png
```

Description : statistiques principales du système.

### Capture 4 - Espace administrateur

Fichier conseillé :

```text
SGA/captures/04-espace-admin.png
```

Description : gestion des salles, promotions et cours.

### Capture 5 - Planning

Fichier conseillé :

```text
SGA/captures/05-planning.png
```

Description : affichage du planning généré automatiquement.

### Capture 6 - Réservation manuelle

Fichier conseillé :

```text
SGA/captures/06-reservation.png
```

Description : formulaire de réservation d'une salle avec contrôle des conflits.

## 11. Conclusion

Le système SGA répond aux besoins principaux d'une gestion simple des auditoires et des horaires. Il permet de gérer les données de base, de générer un planning, de réserver manuellement une salle et d'éviter les conflits importants.

Le projet est structuré de manière claire autour de pages PHP spécialisées et d'un fichier `fonctions.php` qui regroupe la logique métier. Le choix du stockage JSON rend l'application légère et facilement exploitable dans un environnement local.

Les corrections apportées au système d'authentification améliorent la fiabilité de la connexion, notamment pour le compte utilisateur avec le mot de passe `user123`, et assurent une alternance correcte des codes de vérification.

