<?php

declare(strict_types=1);

session_start();

// Vérifier l'authentification 2FA
if (!isset($_SESSION['authentifie']) || $_SESSION['authentifie'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/fonctions.php';

$message = '';
$typeMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'generer') {
        $planningGenere = generer_planning();
        if (sauvegarder_planning($planningGenere)) {
            $message = 'Planning généré et sauvegardé avec succès.';
            $typeMessage = 'success';
        } else {
            $message = 'Erreur lors de la sauvegarde du planning.';
            $typeMessage = 'error';
        }
    }

    if ($action === 'vider') {
        if (sauvegarder_planning([])) {
            $message = 'Planning vidé.';
            $typeMessage = 'success';
        } else {
            $message = 'Impossible de vider le planning.';
            $typeMessage = 'error';
        }
    }
}

$planning = charger_planning();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA - Planning</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="navbar">
    <a href="index.php">Accueil</a>
    <a href="admin.php">Espace Admin</a>
    <a href="planning.php" class="active">Planning</a>
    <a href="reservation.php">Réservation</a>
    <a href="logout.php" style="margin-left: auto; background: rgba(255, 100, 100, 0.3);">Déconnexion</a>
</div>

<div class="container">
    <h1 class="page-title">Planning des cours</h1>

    <div class="card">
        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $typeMessage === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" class="inline">
            <input type="hidden" name="action" value="generer">
            <button type="submit" class="btn btn-success">Générer automatiquement</button>
        </form>

        <form method="post" class="inline" onsubmit="return confirm('Confirmer la suppression du planning ?');">
            <input type="hidden" name="action" value="vider">
            <button type="submit" class="btn btn-danger">Vider planning</button>
        </form>

        <p><small>Total des affectations: <?php echo count($planning); ?></small></p>
    </div>

    <div class="card table-wrap">
        <?php echo afficher_planning_html($planning); ?>
    </div>
</div>
</body>
</html>
