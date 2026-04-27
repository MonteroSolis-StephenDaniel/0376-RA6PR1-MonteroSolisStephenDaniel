<?php
/**
 * Pàgina de logout
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 *
 * Aquest fitxer s'encarrega de tancar la sessió de l'usuari.
 * Utilitza session_unset() per eliminar totes les variables de sessió
 * i session_destroy() per destruir la sessió completament.
 */

// Iniciar sessió (necessari per poder-la destruir)
session_start();

// Incloure fitxers necessaris
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Tancar sessió
logoutUser();

// Redireccionar a la pàgina de login
header('Location: login.php');
exit;
