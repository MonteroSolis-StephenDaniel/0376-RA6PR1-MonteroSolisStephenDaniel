<?php
/**
 * Funcions d'autenticació i gestió de sessions
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 *
 * Aquest fitxer conté les funcions per al registre, login, logout
 * i verificació de sessions d'usuaris.
 */

// Iniciar sessió si no està iniciada
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Configuració de seguretat per a la sessió
        ini_set('session.cookie_httponly', 1); // Prevenir accés JavaScript a cookies
        ini_set('session.use_strict_mode', 1); // Prevenir fixació de sessió
        session_start();
    }
}

// Registre d'un nou usuari
function registerUser($email, $password, $firstName, $lastName, $departmentId = null) {
    // Validar dades d'entrada
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    $firstName = htmlspecialchars(trim($firstName), ENT_QUOTES, 'UTF-8');
    $lastName = htmlspecialchars(trim($lastName), ENT_QUOTES, 'UTF-8');

    // Validacions bàsiques
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Email no vàlid'];
    }

    if (strlen($password) < 8) {
        return ['success' => false, 'message' => 'La contrasenya ha de tenir almenys 8 caràcters'];
    }

    // Xifrar la contrasenya amb password_hash
    // L'algorisme per defecte és PASSWORD_DEFAULT (actualment bcrypt)
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    try {
        $sql = "INSERT INTO users (email, password, first_name, last_name, role, department_id)
                VALUES (:email, :password, :first_name, :last_name, 'employee', :department_id)";

        $stmt = executeQuery($sql, [
            ':email' => $email,
            ':password' => $hashedPassword,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':department_id' => $departmentId
        ]);

        if ($stmt) {
            return ['success' => true, 'message' => 'Usuari registrat correctament'];
        } else {
            return ['success' => false, 'message' => "Error en registrar l'usuari. Potser l'email ja existeix."];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error en registrar l'usuari: " . $e->getMessage()];
    }
}

// Login d'usuari
function loginUser($email, $password) {
    startSecureSession();

    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);

    try {
        // Buscar usuari per email
        $sql = "SELECT id, email, password, first_name, last_name, role, department_id, is_active
                FROM users WHERE email = :email LIMIT 1";

        $stmt = executeQuery($sql, [':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'Email o contrasenya incorrectes'];
        }

        // Verificar contrasenya amb password_verify
        // Aquesta funció compara la contrasenya plana amb el hash emmagatzemat
        // sense necessitat de conèixer la contrasenya real
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Email o contrasenya incorrectes'];
        }

        // Verificar si l'usuari està actiu
        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'El compte està desactivat. Contacti amb l\'administrador.'];
        }

        // Regenerar ID de sessió per prevenir fixació de sessió
        session_regenerate_id(true);

        // Guardar dades a la sessió
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_department'] = $user['department_id'];
        $_SESSION['login_time'] = time();

        return ['success' => true, 'message' => 'Benvingut/da, ' . $user['first_name']];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error en iniciar sessió: " . $e->getMessage()];
    }
}

// Logout d'usuari
function logoutUser() {
    startSecureSession();

    // Eliminar totes les variables de sessió
    $_SESSION = array();

    // Eliminar la cookie de sessió si existeix
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }

    // Destruir la sessió
    session_destroy();

    // Redirigir a la pàgina de login
    header('Location: login.php');
    exit;
}

// Verificar si l'usuari està loguejat
function isLoggedIn() {
    startSecureSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Obtenir dades de l'usuari actual
function getCurrentUser() {
    startSecureSession();

    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['user_email'],
        'name' => $_SESSION['user_name'],
        'role' => $_SESSION['user_role'],
        'department' => $_SESSION['user_department']
    ];
}

// Verificar si l'usuari té un rol específic
function hasRole($role) {
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }

    if (is_array($role)) {
        return in_array($user['role'], $role);
    }

    return $user['role'] === $role;
}

// Redirigir si no està loguejat
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Redirigir si no té el rol necessari
function requireRole($role) {
    requireLogin();

    if (!hasRole($role)) {
        header('Location: dashboard.php?error=unauthorized');
        exit;
    }
}

// Obtenir informació detallada de l'usuari des de la BD
function getUserById($userId) {
    try {
        $sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.role, u.department_id,
                       u.hire_date, u.daily_hours_target, u.is_active, u.created_at,
                       d.name as department_name
                FROM users u
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE u.id = :id LIMIT 1";

        $stmt = executeQuery($sql, [':id' => $userId]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

// Actualitzar contrasenya
function updatePassword($userId, $oldPassword, $newPassword) {
    // Verificar contrasenya actual
    try {
        $sql = "SELECT password FROM users WHERE id = :id LIMIT 1";
        $stmt = executeQuery($sql, [':id' => $userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'La contrasenya actual no és correcta'];
        }

        // Actualitzar contrasenya
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = executeQuery($sql, [
            ':password' => $hashedPassword,
            ':id' => $userId
        ]);

        return ['success' => true, 'message' => 'Contrasenya actualitzada correctament'];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error en actualitzar la contrasenya: " . $e->getMessage()];
    }
}