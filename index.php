<?php

declare(strict_types=1);

session_start();

// Rediriger vers la page de connexion du système SGA
header('Location: SGA/login.php');
exit;