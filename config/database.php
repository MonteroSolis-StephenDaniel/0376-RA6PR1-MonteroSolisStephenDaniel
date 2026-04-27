<?php
/**
 * Configuració de la connexió a la base de dades
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 *
 * Aquest fitxer conté els paràmetres de connexió a MySQL utilitzant PDO.
 * S'utilitza un bloc try-catch per capturar errors i evitar mostrar informació sensible.
 */

// Definim les constants de connexió
// En producció, aquestes dades haurien d'estar en variables d'entorn
define('DB_HOST', 'localhost');
define('DB_NAME', 'time_tracking');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Funció per obtenir la connexió PDO
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            // DSN (Data Source Name) - Identificador de la font de dades
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

            // Opcions de PDO per a seguretat i rendiment
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Llençar excepcions en cas d'error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retornar arrays associatius
                PDO::ATTR_EMULATE_PREPARES   => false,                  // Utilizar prepared statements natius
                PDO::ATTR_PERSISTENT         => true,                   // Conexiones persistentes (evita reconexiones)
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                PDO::ATTR_TIMEOUT             => 5                       // Timeout general
            ];

            // Crear la connexió PDO
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        } catch (PDOException $e) {
            // En cas d'error, no mostrem el missatge complet (podria contenir informació sensible)
            // En producció, hauríem de logar l'error a un fitxer segur
            error_log("Error de connexió a la base de dades: " . $e->getMessage());

            // Mostrem un missatge genèric a l'usuari
            die("Error de connexió a la base de dades. Si us plau, contacti amb l'administrador.");
        }
    }

    return $pdo;
}

// Funció per tancar la connexió (alliberar recursos)
function closeDBConnection() {
    global $pdo;
    $pdo = null;
}

// Funció auxiliar per executar consultes amb prepared statements
function executeQuery($sql, $params = []) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        // Si error de conexión, intentar reconectar una vez
        if (str_contains($e->getMessage(), 'unable to connect') || 
            str_contains($e->getMessage(), 'Lost connection') ||
            str_contains($e->getMessage(), 'has gone away')) {
            
            error_log("Intento de reconexión automatica a base de datos...");
            
            // Reiniciar conexion
            closeDBConnection();
            $pdo = getDBConnection();
            
            // Intentar consulta una vez mas
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            } catch (PDOException $e2) {
                error_log("Error despues de reconexion: " . $e2->getMessage());
            }
        }
        
        error_log("Error en executar consulta: " . $e->getMessage());
        return false;
    }
}

// Funció per obtenir l'últim ID inserit
function getLastInsertId() {
    $pdo = getDBConnection();
    return $pdo->lastInsertId();
}