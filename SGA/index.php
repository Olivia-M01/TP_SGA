<?php

declare(strict_types=1);

session_start();

// Vérifier l'authentification 2FA
if (!isset($_SESSION['authentifie']) || $_SESSION['authentifie'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/fonctions.php';

$salles = charger_salles();
$promotions = charger_promotions();
$cours = charger_cours();
$options = charger_options();
$planning = charger_planning();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA - Accueil</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="navbar">
    <a href="index.php" class="active">Accueil</a>
    <a href="admin.php">Espace Admin</a>
    <a href="planning.php">Planning</a>
    <a href="reservation.php">Réservation</a>
    <a href="logout.php" style="margin-left: auto; background: rgba(255, 100, 100, 0.3);">Déconnexion</a>
</div>

<div class="container">
    <div class="card card-hero">
        <h1>Système de Gestion des Auditoires et des Horaires (SGA)</h1>
        <h2>Bienvenue sur le SGA</h2>
        <p>Système de gestion des auditoires et horaires</p>
        <p>Optimisez vos plannings, évitez les conflits, réservez facilement</p>
    </div>

    <div class="grid">
        <div class="card card-stat gradient-1">
            <h3>Salles</h3>
            <div class="stat-number"><?php echo count($salles); ?></div>
            <div class="stat-label">Auditoires disponibles</div>
        </div>

        <div class="card card-stat gradient-2">
            <h3>Promotions</h3>
            <div class="stat-number"><?php echo count($promotions); ?></div>
            <div class="stat-label">Groupes d'étudiants</div>
        </div>

        <div class="card card-stat gradient-3">
            <h3>Cours</h3>
            <div class="stat-number"><?php echo count($cours); ?></div>
            <div class="stat-label">Matières enseignées</div>
        </div>

        <div class="card card-stat gradient-1">
            <h3>Options</h3>
            <div class="stat-number"><?php echo count($options); ?></div>
            <div class="stat-label">Paramètres</div>
        </div>

        <div class="card card-stat gradient-2">
            <h3>Planning</h3>
            <div class="stat-number"><?php echo count($planning); ?></div>
            <div class="stat-label">Créneaux générés</div>
        </div>
    </div>
</div>
</body>
</html>
