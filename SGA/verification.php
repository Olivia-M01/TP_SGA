<?php

declare(strict_types=1);

session_start();

// Rediriger vers login.php car la vérification se fait maintenant sur la page de connexion
header('Location: login.php');
exit;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA - Vérification 2FA</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .verification-container {
            width: 100%;
            max-width: 400px;
        }

        .verification-card {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(41, 128, 185, 0.22);
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 18px 40px rgba(52, 152, 219, 0.16);
        }

        .verification-card h1 {
            text-align: center;
            color: #1e5f8f;
            margin-bottom: 10px;
            font-size: 1.8rem;
        }

        .verification-card p {
            text-align: center;
            color: #5a7a9e;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }

        .verification-card form {
            margin: 0;
        }

        .verification-card label {
            color: #5a7a9e;
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
        }

        .verification-card input {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(41, 128, 185, 0.25);
            border-radius: 10px;
            margin-bottom: 16px;
            background: #f1f7ff;
            color: #1a3a52;
            font-family: 'Courier New', monospace;
            font-size: 1.2rem;
            text-align: center;
            letter-spacing: 2px;
        }

        .verification-card input:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 0 4px rgba(41, 128, 185, 0.28);
        }

        .verification-card button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(140deg, #2980b9, #1e5f8f);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            font-size: 1rem;
            box-shadow: 0 10px 18px rgba(30, 95, 143, 0.3);
            transition: transform 0.16s ease, filter 0.2s ease;
        }

        .verification-card button:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
        }

        .alert {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            font-weight: 600;
        }

        .alert-error {
            background: #fff1f2;
            border-color: #ffccd1;
            color: #9f1d31;
        }

        .alert-success {
            background: #f7efe8;
            border-color: #d7b89b;
            color: #654226;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #2980b9;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="verification-container">
    <div class="verification-card">
        <h1>Vérification 2FA</h1>
        <p>Entrez le code de vérification à 6 chiffres</p>

        <!-- AFFICHAGE TEMPORAIRE POUR LES TESTS - À SUPPRIMER EN PRODUCTION -->
        <div style="background: #f0f8ff; border: 1px solid #2980b9; border-radius: 8px; padding: 10px; margin-bottom: 20px; text-align: center; font-family: monospace; font-size: 1.2rem; color: #1e5f8f;">
            <strong>Code de test :</strong> <?php echo isset($_SESSION['code_2fa']) ? htmlspecialchars($_SESSION['code_2fa'], ENT_QUOTES, 'UTF-8') : 'Erreur'; ?>
            <br><small style="color: #666; font-size: 0.8rem;">(Visible uniquement pour les tests - supprimer en production)</small>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $typeMessage === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label for="code_2fa">Code de vérification</label>
            <input 
                type="text" 
                id="code_2fa" 
                name="code_2fa" 
                required 
                autofocus
                maxlength="6"
                inputmode="numeric"
                placeholder="000000"
            >

            <button type="submit">Vérifier</button>
        </form>

        <div class="back-link">
            <a href="login.php">Retour à la connexion</a>
        </div>
    </div>
</div>
</body>
</html>
