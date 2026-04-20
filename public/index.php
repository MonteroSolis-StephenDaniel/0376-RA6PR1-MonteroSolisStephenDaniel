<?php
/**
 * Pàgina principal - Redirecciona al login
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 */

// Iniciar sessió
session_start();

// Si ja està loguejat, redirigir al dashboard
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Redirigir al login
header('Location: login.php');
exit;