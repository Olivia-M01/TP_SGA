<?php

declare(strict_types=1);

session_start();

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
header('Location: login.php');
exit;
