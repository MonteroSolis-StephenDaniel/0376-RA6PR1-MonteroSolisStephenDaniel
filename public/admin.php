<?php
/**
 * Panell d'administració
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 */

// Iniciar sessió i incloure fitxers necessaris
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar que l'usuari està loguejat i té rol d'admin o manager
requireRole(['admin', 'manager']);

// Obtenir dades de l'usuari actual
$user = getCurrentUser();
$userId = $user['id'];
$userRole = $user['role'];

// Missatges
$message = '';
$messageType = '';

// Processar accions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Crear usuari (només admin)
    if (isset($_POST['action']) && $_POST['action'] === 'create_user' && hasRole('admin')) {
        $email = cleanInput($_POST['email']);
        $password = $_POST['password'];
        $firstName = cleanInput($_POST['first_name']);
        $lastName = cleanInput($_POST['last_name']);
        $role = $_POST['role'];
        $departmentId = !empty($_POST['department_id']) ? intval($_POST['department_id']) : null;

        if (!empty($email) && !empty($password) && !empty($firstName) && !empty($lastName)) {
            $result = registerUser($email, $password, $firstName, $lastName, $departmentId);
            if ($result['success']) {
                // Actualitzar rol si no és employee
                if ($role !== 'employee') {
                    try {
                        $sql = "UPDATE users SET role = :role WHERE email = :email";
                        executeQuery($sql, [':role' => $role, ':email' => $email]);
                    } catch (Exception $e) {}
                }
                $message = 'Usuari creat correctament';
                $messageType = 'success';
            } else {
                $message = $result['message'];
                $messageType = 'error';
            }
        } else {
            $message = 'Tots els camps són obligatoris';
            $messageType = 'error';
        }
    }

    // Assignar usuari a projecte
    if (isset($_POST['action']) && $_POST['action'] === 'assign_user') {
        $projectId = intval($_POST['project_id']);
        $targetUserId = intval($_POST['user_id']);
        $role = cleanInput($_POST['project_role']);
        $assignedHours = floatval($_POST['assigned_hours']);

        $result = assignUserToProject($projectId, $targetUserId, $role, $assignedHours);
        if ($result['success']) {
            $message = 'Usuari assignat correctament';
            $messageType = 'success';
        } else {
            $message = $result['message'];
            $messageType = 'error';
        }
    }

    // Eliminar usuari (només admin)
    if (isset($_POST['action']) && $_POST['action'] === 'delete_user' && hasRole('admin')) {
        $targetUserId = intval($_POST['user_id']);
        
        // No permetre eliminar-se a si mateix
        if ($targetUserId == $userId) {
            $message = 'No pots eliminar el teu propi usuari';
            $messageType = 'error';
        } else {
            try {
                // Marcar usuari com inactiu (soft delete)
                $sql = "UPDATE users SET is_active = 0 WHERE id = :id";
                executeQuery($sql, [':id' => $targetUserId]);
                
                $message = 'Usuari eliminat correctament';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Error en eliminar l\'usuari: ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

// Obtenir dades per a l'administració
$users = getAllUsers();
$departments = getAllDepartments();
$projects = getAllActiveProjects();

// Estadístiques generals
try {
    $sql = "SELECT
            (SELECT COUNT(*) FROM users WHERE is_active = 1) as total_users,
            (SELECT COUNT(*) FROM projects WHERE status = 'active') as total_projects,
            (SELECT COUNT(*) FROM time_entries WHERE entry_date = CURDATE()) as today_entries,
            (SELECT SUM(TIMESTAMPDIFF(MINUTE, clock_in, COALESCE(clock_out, NOW())) - break_minutes) / 60
             FROM time_entries WHERE entry_date = CURDATE() AND clock_out IS NOT NULL) as today_hours";
    $stmt = executeQuery($sql);
    $stats = $stmt->fetch();
} catch (Exception $e) {
    $stats = ['total_users' => 0, 'total_projects' => 0, 'today_entries' => 0, 'today_hours' => 0];
}

// Usuaris amb alertes recents
try {
    $sql = "SELECT u.id, u.first_name, u.last_name, u.email,
                   COUNT(a.id) as alert_count
            FROM users u
            LEFT JOIN alerts a ON u.id = a.user_id AND a.is_read = 0
            WHERE u.is_active = 1
            GROUP BY u.id
            HAVING alert_count > 0
            ORDER BY alert_count DESC
            LIMIT 10";
    $stmt = executeQuery($sql);
    $usersWithAlerts = $stmt->fetchAll();
} catch (Exception $e) {
    $usersWithAlerts = [];
}

// Fitxatges d'avui
try {
    $sql = "SELECT te.id, te.clock_in, te.clock_out, te.entry_date,
                   u.first_name, u.last_name, u.email,
                   p.name as project_name,
                   TIMESTAMPDIFF(MINUTE, te.clock_in, COALESCE(te.clock_out, NOW())) as minutes_worked
            FROM time_entries te
            JOIN users u ON te.user_id = u.id
            LEFT JOIN projects p ON te.project_id = p.id
            WHERE te.entry_date = CURDATE()
            ORDER BY te.clock_in DESC";
    $stmt = executeQuery($sql);
    $todayEntries = $stmt->fetchAll();
} catch (Exception $e) {
    $todayEntries = [];
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administració - Time Tracking</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
        }
        .navbar {
            background-color: #343a40;
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar h1 {
            font-size: 1.5rem;
        }
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
        }
        .navbar a:hover {
            background-color: #495057;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        .nav-menu {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .nav-menu a {
            padding: 0.75rem 1.5rem;
            background-color: white;
            color: #333;
            text-decoration: none;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .nav-menu a:hover,
        .nav-menu a.active {
            background-color: #007bff;
            color: white;
        }
        .section {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #333;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f4f4f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .alert {
            padding: 0.75rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
        }
        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th,
        table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        table tr:hover {
            background-color: #f8f9fa;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-content h2 {
            margin-bottom: 1rem;
            border-bottom: none;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            float: right;
        }
        .role-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .role-badge.admin {
            background-color: #dc3545;
            color: white;
        }
        .role-badge.manager {
            background-color: #ffc107;
            color: #000;
        }
        .role-badge.employee {
            background-color: #28a745;
            color: white;
        }
        .alert-count {
            background-color: #dc3545;
            color: white;
            padding: 0.1rem 0.4rem;
            border-radius: 50%;
            font-size: 0.75rem;
        }
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        @media (max-width: 768px) {
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>Time Tracking - Admin</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($user['name']); ?></span>
            <span class="role-badge <?php echo $userRole; ?>"><?php echo ucfirst($userRole); ?></span>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Sortir</a>
        </div>
    </nav>

    <div class="container">
        <!-- Menú de navegació -->
        <div class="nav-menu">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="fichaje.php">⏰ Fitxatge</a>
            <a href="proyectos.php">📁 Projectes</a>
            <a href="reports.php">📈 Informes</a>
            <a href="admin.php" class="active">⚙️ Administració</a>
        </div>

        <!-- Missatges -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Estadístiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="value"><?php echo $stats['total_users']; ?></div>
                <div class="label">Usuaris Actius</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo $stats['total_projects']; ?></div>
                <div class="label">Projectes Actius</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo $stats['today_entries']; ?></div>
                <div class="label">Fitxatges Avui</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo number_format($stats['today_hours'] ?? 0, 1); ?>h</div>
                <div class="label">Hores Avui</div>
            </div>
        </div>

        <div class="two-columns">
            <!-- Usuaris -->
            <div class="section">
                <h2>
                    👥 Usuaris
                    <?php if (hasRole('admin')): ?>
                        <button class="btn btn-primary btn-sm" onclick="openModal('userModal')">+ Nou</button>
                    <?php endif; ?>
                </h2>
                <?php if (empty($users)): ?>
                    <p>No hi ha usuaris registrats.</p>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Departament</th>
                            <?php if (hasRole('admin')): ?>
                            <th>Accions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>
                                <?php
                                $userAlertCount = 0;
                                foreach ($usersWithAlerts as $ua) {
                                    if ($ua['id'] == $u['id']) $userAlertCount = $ua['alert_count'];
                                }
                                if ($userAlertCount > 0):
                                ?>
                                    <span class="alert-count" title="<?php echo $userAlertCount; ?> alertes">
                                        <?php echo $userAlertCount; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="role-badge <?php echo $u['role']; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($u['department_name'] ?? '---'); ?></td>
                            <?php if (hasRole('admin')): ?>
                            <td>
                                <?php if ($u['id'] != $userId): ?>
                                <form method="POST" action="admin.php" onsubmit="return confirm('Estàs segur que vols eliminar aquest usuari?');" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn btn-sm" style="background-color: #dc3545; color: white;">🗑️ Eliminar</button>
                                </form>
                                <?php else: ?>
                                <span class="text-muted">---</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Fitxatges d'avui -->
            <div class="section">
                <h2>⏰ Fitxatges d'Avui</h2>
                <?php if (empty($todayEntries)): ?>
                    <p>No hi ha fitxatges registrats avui.</p>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Usuari</th>
                            <th>Entrada</th>
                            <th>Sortida</th>
                            <th>Projecte</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($todayEntries as $entry): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']); ?>
                            </td>
                            <td><?php echo date('H:i', strtotime($entry['clock_in'])); ?></td>
                            <td>
                                <?php echo $entry['clock_out'] ? date('H:i', strtotime($entry['clock_out'])) : '---'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($entry['project_name'] ?? '---'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Assignar usuaris a projectes -->
        <div class="section">
            <h2>📁 Assignar Usuaris a Projectes</h2>
            <form method="POST" action="admin.php" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
                <input type="hidden" name="action" value="assign_user">

                <div class="form-group" style="flex: 1; min-width: 150px;">
                    <label for="project_id">Projecte:</label>
                    <select name="project_id" id="project_id" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>">
                                <?php echo htmlspecialchars($project['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="flex: 1; min-width: 150px;">
                    <label for="user_id">Usuari:</label>
                    <select name="user_id" id="user_id" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?php echo $u['id']; ?>">
                                <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="flex: 1; min-width: 120px;">
                    <label for="project_role">Rol:</label>
                    <select name="project_role" id="project_role">
                        <option value="member">Membre</option>
                        <option value="lead">Líder</option>
                        <option value="viewer">Visualitzador</option>
                    </select>
                </div>

                <div class="form-group" style="flex: 1; min-width: 100px;">
                    <label for="assigned_hours">Hores:</label>
                    <input type="number" name="assigned_hours" id="assigned_hours"
                           value="0" min="0" step="0.5">
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Assignar</button>
                </div>
            </form>
        </div>

        <!-- Alertes recents -->
        <?php if (!empty($usersWithAlerts)): ?>
        <div class="section">
            <h2>⚠️ Usuaris amb Alertes Pendents</h2>
            <table>
                <thead>
                    <tr>
                        <th>Usuari</th>
                        <th>Email</th>
                        <th>Alertes Pendents</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usersWithAlerts as $ua): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ua['first_name'] . ' ' . $ua['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($ua['email']); ?></td>
                        <td>
                            <span class="alert-count"><?php echo $ua['alert_count']; ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal per crear usuari (només admin) -->
    <?php if (hasRole('admin')): ?>
    <div class="modal" id="userModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal('userModal')">&times;</button>
            <h2>Crear Nou Usuari</h2>
            <form method="POST" action="admin.php">
                <input type="hidden" name="action" value="create_user">

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Nom *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Cognoms *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="password">Contrasenya *</label>
                    <input type="password" id="password" name="password" required minlength="8">
                </div>

                <div class="form-group">
                    <label for="role">Rol *</label>
                    <select name="role" id="role" required>
                        <option value="employee">Employat</option>
                        <option value="manager">Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="department_id">Departament</label>
                    <select name="department_id" id="department_id">
                        <option value="">Cap</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal('userModal')">Cancel·lar</button>
                    <button type="submit" class="btn btn-primary">Crear Usuari</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Tancar modal amb ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(function(modal) {
                    modal.classList.remove('active');
                });
            }
        });

        // Tancar modal fent click fora
        document.querySelectorAll('.modal').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>