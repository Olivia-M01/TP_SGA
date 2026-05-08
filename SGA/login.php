<?php

declare(strict_types=1);

session_start();

// Gérer le retour à l'étape 1
if (isset($_GET['reset']) && $_GET['reset'] === '1') {
    unset($_SESSION['etape_auth']);
    unset($_SESSION['en_attente_2fa']);
    unset($_SESSION['code_2fa']);
    unset($_SESSION['user_info']);
    $etape = 1;
    header('Location: login.php');
    exit;
}

// Si l'utilisateur est déjà connecté et a passé le 2FA, rediriger vers l'accueil
if (isset($_SESSION['authentifie']) && $_SESSION['authentifie'] === true) {
    header('Location: index.php');
    exit;
}

// Initialiser les variables
$message = '';
$typeMessage = '';
$etape = $_SESSION['etape_auth'] ?? 1; // 1 = formulaire initial, 2 = vérification code

// Codes de test qui alternent
$codes_test = ['1234', '5678', '9012'];

function prochain_code_2fa(array $codes): string
{
    $cheminIndex = __DIR__ . '/data/auth_code_index.txt';
    $index = 0;

    if (file_exists($cheminIndex)) {
        $contenu = file_get_contents($cheminIndex);
        if ($contenu !== false && trim($contenu) !== '') {
            $index = (int) trim($contenu);
        }
    }

    $index = $index % count($codes);
    $code = (string) $codes[$index];
    file_put_contents($cheminIndex, (string) (($index + 1) % count($codes)), LOCK_EX);

    return $code;
}

// Utilisateurs autorisés (simples, sans base de données)
$utilisateurs_autorises = [
    'admin' => 'admin123',
    'utilisateur' => 'user123',
];

// Si l'utilisateur est en attente de vérification 2FA, rester sur cette page
if (isset($_SESSION['en_attente_2fa']) && $_SESSION['en_attente_2fa'] === true) {
    $etape = 2;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($etape === 1) {
        // Étape 1 : Validation des informations personnelles
        $prenom = trim((string) ($_POST['prenom'] ?? ''));
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $nomUtilisateur = trim((string) ($_POST['utilisateur'] ?? ''));

        if ($prenom === '' || $nom === '' || $email === '' || $nomUtilisateur === '') {
            $message = 'Tous les champs sont obligatoires.';
            $typeMessage = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
            $message = 'Adresse email invalide. Utilisez un format valide (ex: nom@domaine.com).';
            $typeMessage = 'error';
        } elseif (!isset($utilisateurs_autorises[$nomUtilisateur])) {
            $message = 'Rôle invalide.';
            $typeMessage = 'error';
        } else {
            // Étape 1 réussie : passer à l'étape 2
            $code_actuel = prochain_code_2fa($codes_test);
            $_SESSION['etape_auth'] = 2;
            $_SESSION['user_info'] = [
                'prenom' => $prenom,
                'nom' => $nom,
                'email' => $email,
                'role' => $nomUtilisateur
            ];
            $_SESSION['code_2fa'] = $code_actuel;
            $_SESSION['en_attente_2fa'] = true;
            
            
            $message = 'Code de vérification envoyé : <strong>' . $code_actuel . '</strong>';
            $typeMessage = 'success';
            $etape = 2;
        }
    } elseif ($etape === 2) {
        // Étape 2 : Vérification du code et mot de passe
        $code_saisi = trim((string) ($_POST['code_verification'] ?? ''));
        $motDePasse = trim((string) ($_POST['mot_de_passe'] ?? ''));
        
        $user_info = $_SESSION['user_info'] ?? [];
        $role = $user_info['role'] ?? '';

        if ($code_saisi === '' || $motDePasse === '') {
            $message = 'Veuillez entrer le code et le mot de passe.';
            $typeMessage = 'error';
        } elseif ($code_saisi !== $_SESSION['code_2fa']) {
            $message = 'Code de vérification incorrect.';
            $typeMessage = 'error';
        } elseif (empty($role) || !isset($utilisateurs_autorises[$role])) {
            $message = 'Erreur de session. Veuillez recommencer.';
            $typeMessage = 'error';
        } elseif ($utilisateurs_autorises[$role] !== $motDePasse) {
            $message = 'Mot de passe incorrect.';
            $typeMessage = 'error';
        } else {
            // Authentification complète réussie
            $_SESSION['authentifie'] = true;
            $_SESSION['utilisateur'] = $role;
            unset($_SESSION['en_attente_2fa']);
            unset($_SESSION['code_2fa']);
            unset($_SESSION['etape_auth']);
            
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SGA - Connexion</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 400px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(41, 128, 185, 0.22);
            border-radius: 18px;
            padding: 40px;
            box-shadow: 0 18px 40px rgba(52, 152, 219, 0.16);
        }

        .login-card h1 {
            text-align: center;
            color: #1e5f8f;
            margin-bottom: 30px;
            font-size: 1.8rem;
        }

        .login-card form {
            margin: 0;
        }

        .login-card label {
            color: #5a7a9e;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .login-card input {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(41, 128, 185, 0.25);
            border-radius: 10px;
            margin-bottom: 16px;
            background: #f1f7ff;
            color: #1a3a52;
            font-family: inherit;
        }

        .login-card input:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 0 4px rgba(41, 128, 185, 0.28);
        }

        .login-card select {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(41, 128, 185, 0.25);
            border-radius: 10px;
            margin-bottom: 16px;
            background: #f1f7ff;
            color: #1a3a52;
            font-family: inherit;
            cursor: pointer;
            font-size: 1rem;
        }

        .login-card select:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 0 4px rgba(41, 128, 185, 0.28);
        }

        .login-card select {
            width: 100%;
            padding: 12px;
            border: 1px solid rgba(41, 128, 185, 0.25);
            border-radius: 10px;
            margin-bottom: 16px;
            background: #f1f7ff;
            color: #1a3a52;
            font-family: inherit;
            cursor: pointer;
            font-size: 1rem;
        }

        .login-card select:focus {
            outline: none;
            border-color: #2980b9;
            box-shadow: 0 0 0 4px rgba(41, 128, 185, 0.28);
        }

        .login-card button {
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

        .login-card button:hover {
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
    </style>
</head>
<body>
<div class="login-container">
    <div class="login-card">
        <h1>SGA - Connexion</h1>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $typeMessage === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <?php if ($etape === 1): ?>
                <!-- Étape 1 : Informations personnelles -->
                <h2 style="text-align: center; color: #1e5f8f; margin-bottom: 20px; font-size: 1.1rem;">Étape 1 : Informations personnelles</h2>
                
                <label for="prenom">Prénom</label>
                <input 
                    type="text" 
                    id="prenom" 
                    name="prenom" 
                    required
                    autofocus
                    placeholder="Votre prénom"
                >

                <label for="nom">Nom</label>
                <input 
                    type="text" 
                    id="nom" 
                    name="nom" 
                    required
                    placeholder="Votre nom"
                >

                <label for="email">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required
                    placeholder="votre.email@exemple.com"
                >

                <label for="utilisateur">Rôle</label>
                <select 
                    id="utilisateur" 
                    name="utilisateur" 
                    required
                >
                    <option value="">-- Sélectionnez un rôle --</option>
                    <option value="admin">Administrateur</option>
                    <option value="utilisateur">Utilisateur</option>
                </select>

                <button type="submit">Envoyer le code de vérification</button>
                
            <?php elseif ($etape === 2): ?>
                <!-- Étape 2 : Vérification -->
                <h2 style="text-align: center; color: #1e5f8f; margin-bottom: 20px; font-size: 1.1rem;">Étape 2 : Vérification</h2>

                <?php $user_info = $_SESSION['user_info'] ?? []; ?>
                <div style="background: #f0f8ff; border: 1px solid #2980b9; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <strong><?php echo htmlspecialchars($user_info['prenom'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    <?php echo htmlspecialchars($user_info['nom'] ?? '', ENT_QUOTES, 'UTF-8'); ?>,</strong> voici votre code d'authentification :<br>
                    <span style="font-family: monospace; font-size: 1.4rem; color: #1e5f8f; font-weight: bold; margin-top: 10px; display: block;">
                        <?php echo htmlspecialchars($_SESSION['code_2fa'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <small style="color: #666; display: block; margin-top: 10px;">
                        <strong>Instructions :</strong> Entrez ce code dans le champ "Code de vérification" ci-dessous,<br>
                        puis votre mot de passe (<strong><?php echo $user_info['role'] === 'admin' ? 'admin123' : 'user123'; ?></strong> pour <?php echo $user_info['role'] === 'admin' ? 'Administrateur' : 'Utilisateur'; ?>).
                    </small>
                </div>

                <label for="code_verification">Code de verification</label>
                <input
                    type="text"
                    id="code_verification"
                    name="code_verification"
                    required
                    autofocus
                    maxlength="4"
                    inputmode="numeric"
                    placeholder="Entrez le code à 4 chiffres"
                >

                <label for="mot_de_passe">Mot de passe</label>
                <input 
                    type="password" 
                    id="mot_de_passe" 
                    name="mot_de_passe" 
                    required
                    placeholder="Votre mot de passe"
                >

                <button type="submit">Se connecter</button>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="login.php?reset=1" style="color: #2980b9; text-decoration: none; font-size: 0.9rem;">← Retour à l'étape 1</a>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>
</body>
</html>
