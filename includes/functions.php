<?php
/**
 * Funcions generals de l'aplicació
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 *
 * Aquest fitxer conté funcions utilitàries per a tota l'aplicació.
 */

// Incluir fitxers necessaris
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Funcions de seguretat i validació
 */

// Netejar dades d'entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Validar email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validar data
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Funcions de temps i fitxatge
 */

// Fitxar entrada
function clockIn($userId, $projectId = null, $description = '') {
    try {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Verificar si ja ha fitxat avui
        $sql = "SELECT id FROM time_entries
                WHERE user_id = :user_id AND entry_date = :entry_date
                AND clock_out IS NULL LIMIT 1";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':entry_date' => $today
        ]);

        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Ja has fitxat l\'entrada avui'];
        }

        // Insertar nou fitxatge
        $sql = "INSERT INTO time_entries (user_id, project_id, entry_date, clock_in, description)
                VALUES (:user_id, :project_id, :entry_date, :clock_in, :description)";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':project_id' => $projectId,
            ':entry_date' => $today,
            ':clock_in' => $now,
            ':description' => cleanInput($description)
        ]);

        if ($stmt) {
            return ['success' => true, 'message' => 'Entrada registrada correctament', 'time' => $now];
        }

        return ['success' => false, 'message' => "Error en registrar l'entrada"];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}

// Fitxar sortida
function clockOut($userId, $breakMinutes = 0) {
    try {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Buscar fitxatge d'avui
        $sql = "SELECT id, clock_in FROM time_entries
                WHERE user_id = :user_id AND entry_date = :entry_date
                AND clock_out IS NULL LIMIT 1";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':entry_date' => $today
        ]);

        $entry = $stmt->fetch();

        if (!$entry) {
            return ['success' => false, 'message' => 'No has fitxat l\'entrada avui'];
        }

        // Actualitzar sortida
        $sql = "UPDATE time_entries
                SET clock_out = :clock_out, break_minutes = :break_minutes
                WHERE id = :id";

        $stmt = executeQuery($sql, [
            ':clock_out' => $now,
            ':break_minutes' => intval($breakMinutes),
            ':id' => $entry['id']
        ]);

        if ($stmt) {
            // Calcular hores treballades
            $clockIn = new DateTime($entry['clock_in']);
            $clockOut = new DateTime($now);
            $interval = $clockIn->diff($clockOut);
            $hoursWorked = $interval->h + ($interval->i / 60);
            $hoursWorked -= ($breakMinutes / 60);

            return [
                'success' => true,
                'message' => 'Sortida registrada correctament',
                'time' => $now,
                'hours_worked' => round($hoursWorked, 2)
            ];
        }

        return ['success' => false, 'message' => "Error en registrar la sortida"];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}

// Obtenir fitxatges d'un usuari per data
function getTimeEntries($userId, $startDate = null, $endDate = null) {
    try {
        if (!$startDate) {
            $startDate = date('Y-m-01'); // Primer dia del mes actual
        }
        if (!$endDate) {
            $endDate = date('Y-m-d'); // Avui
        }

        $sql = "SELECT te.id, te.entry_date, te.clock_in, te.clock_out, te.break_minutes,
                       te.description, p.name as project_name,
                       TIMESTAMPDIFF(MINUTE, te.clock_in, COALESCE(te.clock_out, NOW())) as minutes_worked
                FROM time_entries te
                LEFT JOIN projects p ON te.project_id = p.id
                WHERE te.user_id = :user_id
                AND te.entry_date BETWEEN :start_date AND :end_date
                ORDER BY te.entry_date DESC, te.clock_in DESC";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);

        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Obtenir fitxatge actual (si està treballant)
function getCurrentClockIn($userId) {
    try {
        $today = date('Y-m-d');

        $sql = "SELECT te.id, te.clock_in, te.entry_date, p.name as project_name
                FROM time_entries te
                LEFT JOIN projects p ON te.project_id = p.id
                WHERE te.user_id = :user_id AND te.entry_date = :entry_date
                AND te.clock_out IS NULL LIMIT 1";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':entry_date' => $today
        ]);

        return $stmt->fetch();

    } catch (Exception $e) {
        return null;
    }
}

/**
 * Funcions de projectes
 */

// Obtenir projectes d'un usuari
function getUserProjects($userId) {
    try {
        // Obtener proyectos donde el usuario es miembro O es el creador del proyecto
        $sql = "SELECT DISTINCT p.id, p.name, p.description, p.status, p.budget_hours, p.start_date, p.end_date,
                       COALESCE(pm.role_in_project, 'creator') as role_in_project, 
                       COALESCE(pm.assigned_hours, 0) as assigned_hours
                FROM projects p
                LEFT JOIN project_members pm ON p.id = pm.project_id
                WHERE (pm.user_id = :user_id OR p.created_by = :user_id2) AND p.status = 'active'
                ORDER BY p.name";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':user_id2' => $userId
        ]);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Crear projecte
function createProject($name, $description, $clientName, $budgetHours, $startDate, $endDate) {
    try {
        $user = getCurrentUser();

        $sql = "INSERT INTO projects (name, description, client_name, budget_hours, start_date, end_date, created_by, status)
                VALUES (:name, :description, :client_name, :budget_hours, :start_date, :end_date, :created_by, 'active')";

        $stmt = executeQuery($sql, [
            ':name' => cleanInput($name),
            ':description' => cleanInput($description),
            ':client_name' => cleanInput($clientName),
            ':budget_hours' => floatval($budgetHours),
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':created_by' => $user['id']
        ]);

        if ($stmt) {
            global $pdo;
            $projectId = $pdo->lastInsertId();
            
            // Asignar automàticament el creador del projecte com a membre
            assignUserToProject($projectId, $user['id'], 'lead', 0);
            
            return ['success' => true, 'message' => 'Projecte creat correctament', 'id' => $projectId];
        }

        return ['success' => false, 'message' => "Error en crear el projecte"];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}

// Assignar usuari a projecte
function assignUserToProject($projectId, $userId, $role = 'member', $assignedHours = 0) {
    try {
        $sql = "INSERT INTO project_members (project_id, user_id, role_in_project, assigned_hours)
                VALUES (:project_id, :user_id, :role, :assigned_hours)
                ON DUPLICATE KEY UPDATE
                role_in_project = :role, assigned_hours = :assigned_hours";

        $stmt = executeQuery($sql, [
            ':project_id' => $projectId,
            ':user_id' => $userId,
            ':role' => cleanInput($role),
            ':assigned_hours' => floatval($assignedHours)
        ]);

        return ['success' => true, 'message' => 'Usuari assignat correctament'];

    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}

/**
 * Funcions de reports i estadístiques
 */

// Obtenir hores treballades per usuari en un període
function getUserHoursByPeriod($userId, $startDate, $endDate) {
    try {
        $sql = "SELECT SUM(
                    TIMESTAMPDIFF(MINUTE, clock_in, COALESCE(clock_out, NOW())) - break_minutes
                ) / 60 as total_hours
                FROM time_entries
                WHERE user_id = :user_id
                AND entry_date BETWEEN :start_date AND :end_date
                AND clock_out IS NOT NULL";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);

        $result = $stmt->fetch();
        return floatval($result['total_hours'] ?? 0);

    } catch (Exception $e) {
        return 0;
    }
}

// Obtenir hores per projecte
function getProjectHours($projectId, $startDate = null, $endDate = null) {
    try {
        if (!$startDate) {
            $startDate = date('Y-m-01');
        }
        if (!$endDate) {
            $endDate = date('Y-m-d');
        }

        $sql = "SELECT u.first_name, u.last_name,
                       SUM(TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes) / 60 as total_hours
                FROM time_entries te
                JOIN users u ON te.user_id = u.id
                WHERE te.project_id = :project_id
                AND te.entry_date BETWEEN :start_date AND :end_date
                AND te.clock_out IS NOT NULL
                GROUP BY te.user_id
                ORDER BY total_hours DESC";

        $stmt = executeQuery($sql, [
            ':project_id' => $projectId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);

        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Obtenir alertes d'un usuari
function getUserAlerts($userId, $limit = 10) {
    try {
        $sql = "SELECT id, alert_type, entry_date, description, severity, is_read, created_at
                FROM alerts
                WHERE user_id = :user_id
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = executeQuery($sql, [
            ':user_id' => $userId,
            ':limit' => intval($limit)
        ]);

        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Comptar alertes no llegides
function getUnreadAlertsCount($userId) {
    try {
        $sql = "SELECT COUNT(*) as count FROM alerts WHERE user_id = :user_id AND is_read = 0";
        $stmt = executeQuery($sql, [':user_id' => $userId]);
        $result = $stmt->fetch();
        return intval($result['count'] ?? 0);

    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Funcions d'administració
 */

// Obtenir tots els usuaris (per a admin/manager)
function getAllUsers($departmentId = null) {
    try {
        $sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.role, u.department_id,
                       u.hire_date, u.is_active, d.name as department_name
                FROM users u
                LEFT JOIN departments d ON u.department_id = d.id
                WHERE 1=1";

        if ($departmentId) {
            $sql .= " AND u.department_id = :department_id";
        }

        $sql .= " ORDER BY u.last_name, u.first_name";

        $params = [];
        if ($departmentId) {
            $params[':department_id'] = $departmentId;
        }
        $stmt = executeQuery($sql, $params);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Obtenir tots els departaments
function getAllDepartments() {
    try {
        $sql = "SELECT id, name, description FROM departments ORDER BY name";
        $stmt = executeQuery($sql);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Obtenir tots els projectes actius
function getAllActiveProjects() {
    try {
        $sql = "SELECT id, name, client_name, budget_hours, status
                FROM projects WHERE status = 'active' ORDER BY name";
        $stmt = executeQuery($sql);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        return [];
    }
}

// Esborrar projecte
function deleteProject($projectId) {
    try {
        $sql = "DELETE FROM projects WHERE id = :project_id";
        $stmt = executeQuery($sql, [':project_id' => $projectId]);
        
        return ['success' => true, 'message' => 'Projecte esborrat correctament'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => "Error: " . $e->getMessage()];
    }
}
