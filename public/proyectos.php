<?php
/**
 * Pàgina de gestió de projectes
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 */

// Iniciar sessió i incloure fitxers necessaris
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verificar que l'usuari està loguejat
requireLogin();

// Obtenir dades de l'usuari actual
$user = getCurrentUser();
$userId = $user['id'];
$userRole = $user['role'];

// Obtenir projectes segons el rol
if (hasRole(['admin', 'manager'])) {
    // Admin i managers veuen tots els projectes
    try {
        $sql = "SELECT p.*, u.first_name as creator_name, u.last_name as creator_lastname,
                       (SELECT SUM(TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes) / 60
                        FROM time_entries te WHERE te.project_id = p.id AND te.clock_out IS NOT NULL) as total_hours
                FROM projects p
                LEFT JOIN users u ON p.created_by = u.id
                ORDER BY p.status, p.name";
        $stmt = executeQuery($sql);
        $projects = $stmt->fetchAll();
    } catch (Exception $e) {
        $projects = [];
    }
} else {
    // Employats només veuen els seus projectes
    $projects = getUserProjects($userId);

    // Afegir hores totals per projecte
    foreach ($projects as &$project) {
        try {
            $sql = "SELECT SUM(TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes) / 60 as total_hours
                    FROM time_entries te
                    WHERE te.project_id = :project_id AND te.clock_out IS NOT NULL";
            $stmt = executeQuery($sql, [':project_id' => $project['id']]);
            $result = $stmt->fetch();
            $project['total_hours'] = $result['total_hours'] ?? 0;
        } catch (Exception $e) {
            $project['total_hours'] = 0;
        }
    }
}

// Processar creació de projecte (només admin/manager)
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasRole(['admin', 'manager'])) {
    // Crear projecte
    if (isset($_POST['action']) && $_POST['action'] === 'create_project') {
        $name = cleanInput($_POST['name']);
        $description = cleanInput($_POST['description']);
        $clientName = cleanInput($_POST['client_name']);
        $budgetHours = floatval($_POST['budget_hours']);
        $startDate = $_POST['start_date'];
        $endDate = $_POST['end_date'];
        $assignedUserId = !empty($_POST['assigned_user']) ? intval($_POST['assigned_user']) : null;

        if (empty($name)) {
            $message = 'El nom del projecte és obligatori';
            $messageType = 'error';
        } else {
            $result = createProject($name, $description, $clientName, $budgetHours, $startDate, $endDate);
            if ($result['success']) {
                $projectId = $result['id'];
                
                // 🔴 FORZAMOS ASIGNACIÓN DIRECTA EN BASE DE DATOS SIN FUNCIONES
                if ($assignedUserId) {
                    $sql = "INSERT INTO project_members (project_id, user_id, role_in_project, assigned_hours)
                            VALUES (:pid, :uid, 'member', 0)
                            ON DUPLICATE KEY UPDATE role_in_project = 'member'";
                    executeQuery($sql, [':pid' => $projectId, ':uid' => $assignedUserId]);
                }
                
                $message = 'Projecte creat correctament';
                $messageType = 'success';
                
        // Desactivar cache COMPLETAMENTE
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Pragma: no-cache");
        header('Location: proyectos.php?success=1&rnd=' . time());
        exit;
            } else {
                $message = $result['message'];
                $messageType = 'error';
            }
        }
    }
    
    // Esborrar projecte
    if (isset($_POST['action']) && $_POST['action'] === 'delete_project') {
        $projectId = intval($_POST['project_id']);
        $result = deleteProject($projectId);
        
        if ($result['success']) {
            header('Location: proyectos.php?deleted=1');
            exit;
        } else {
            $message = $result['message'];
            $messageType = 'error';
        }
    }
}

// Obtenir llista de usuaris per assignar (només admin/manager)
$users = [];
if (hasRole(['admin', 'manager'])) {
    $users = getAllUsers();
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projectes - Time Tracking</title>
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
            max-width: 1200px;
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
        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .project-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            border-left: 4px solid #007bff;
        }
        .project-card.completed {
            border-left-color: #28a745;
        }
        .project-card.on_hold {
            border-left-color: #ffc107;
        }
        .project-card.cancelled {
            border-left-color: #dc3545;
        }
        .project-card h3 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        .project-card p {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        .project-meta {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #ddd;
        }
        .project-meta span {
            font-size: 0.85rem;
            color: #666;
        }
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .status-badge.active {
            background-color: #d4edda;
            color: #155724;
        }
        .status-badge.completed {
            background-color: #c3e6cb;
            color: #155724;
        }
        .status-badge.on_hold {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-badge.cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .hours-info {
            font-weight: bold;
            color: #007bff;
        }
        .hours-info.over-budget {
            color: #dc3545;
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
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
        .progress-bar {
            width: 100%;
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-bar .progress {
            height: 100%;
            background-color: #007bff;
            border-radius: 4px;
        }
        .progress-bar .progress.over {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>Time Tracking</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($user['name']); ?></span>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Sortir</a>
        </div>
    </nav>

    <div class="container">
        <!-- Menú de navegació -->
        <div class="nav-menu">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="fichaje.php">⏰ Fitxatge</a>
            <a href="proyectos.php" class="active">📁 Projectes</a>
            <a href="reports.php">📈 Informes</a>
            <?php if (hasRole(['admin', 'manager'])): ?>
                <a href="admin.php">⚙️ Administració</a>
            <?php endif; ?>
        </div>

        <!-- Missatges -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Projecte creat correctament</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">Projecte esborrat correctament</div>
        <?php endif; ?>

        <!-- Llistat de projectes -->
        <div class="section">
            <h2>
                📁 Projectes
                <?php if (hasRole(['admin', 'manager'])): ?>
                    <button class="btn btn-primary btn-sm" onclick="openModal()">+ Nou Projecte</button>
                <?php endif; ?>
            </h2>

            <?php if (empty($projects)): ?>
                <p>No hi ha projectes disponibles.</p>
            <?php else: ?>
            <div class="projects-grid">
                <?php foreach ($projects as $project): ?>
                <div class="project-card <?php echo $project['status']; ?>">
                    <h3><?php echo htmlspecialchars($project['name']); ?></h3>
                    <p><?php echo htmlspecialchars($project['description'] ?? ''); ?></p>

                    <?php if ($project['client_name']): ?>
                        <p><strong>Client:</strong> <?php echo htmlspecialchars($project['client_name']); ?></p>
                    <?php endif; ?>

                    <div class="project-meta">
                        <span class="status-badge <?php echo $project['status']; ?>">
                            <?php echo ucfirst($project['status']); ?>
                        </span>
                        <span class="hours-info <?php echo ($project['total_hours'] ?? 0) > ($project['budget_hours'] ?? 0) && ($project['budget_hours'] ?? 0) > 0 ? 'over-budget' : ''; ?>">
                            <?php echo number_format($project['total_hours'] ?? 0, 1); ?>h /
                            <?php echo number_format($project['budget_hours'] ?? 0, 1); ?>h
                        </span>
                    </div>

                    <?php if (($project['budget_hours'] ?? 0) > 0): ?>
                    <div class="progress-bar" style="margin-top: 0.5rem;">
                        <?php
                        $percent = min(100, (($project['total_hours'] ?? 0) / $project['budget_hours']) * 100);
                        $overClass = ($project['total_hours'] ?? 0) > $project['budget_hours'] ? 'over' : '';
                        ?>
                        <div class="progress <?php echo $overClass; ?>" style="width: <?php echo $percent; ?>%"></div>
                    </div>
                    <?php endif; ?>

                    <?php if ($project['start_date'] && $project['end_date']): ?>
                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">
                        📅 <?php echo date('d/m/Y', strtotime($project['start_date'])); ?> -
                        <?php echo date('d/m/Y', strtotime($project['end_date'])); ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if (hasRole(['admin', 'manager'])): ?>
                    <div style="margin-top: 1rem; text-align: right;">
                        <form method="POST" action="proyectos.php" onsubmit="return confirm('Estàs segur que vols esborrar aquest projecte? Aquesta acció no es pot desfer.')">
                            <input type="hidden" name="action" value="delete_project">
                            <input type="hidden" name="project_id" value="<?php echo $project['id']; ?>">
                            <button type="submit" class="btn btn-sm" style="background-color: #dc3545; color: white;">🗑️ Esborrar</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Estadístiques de projectes (només admin/manager) -->
        <?php if (hasRole(['admin', 'manager']) && !empty($projects)): ?>
        <div class="section">
            <h2>📊 Resum de Projectes</h2>
            <table>
                <thead>
                    <tr>
                        <th>Projecte</th>
                        <th>Estat</th>
                        <th>Hores Utilitzades</th>
                        <th>Pressupost</th>
                        <th>% Completat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($project['name']); ?></td>
                        <td>
                            <span class="status-badge <?php echo $project['status']; ?>">
                                <?php echo ucfirst($project['status']); ?>
                            </span>
                        </td>
                        <td><?php echo number_format($project['total_hours'] ?? 0, 1); ?>h</td>
                        <td><?php echo number_format($project['budget_hours'] ?? 0, 1); ?>h</td>
                        <td>
                            <?php if (($project['budget_hours'] ?? 0) > 0): ?>
                                <?php
                                $percent = min(100, (($project['total_hours'] ?? 0) / $project['budget_hours']) * 100);
                                echo number_format($percent, 1) . '%';
                                ?>
                            <?php else: ?>
                                ---
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal per crear projecte -->
    <div class="modal" id="projectModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal()">&times;</button>
            <h2>Crear Nou Projecte</h2>
            <form method="POST" action="proyectos.php">
                <input type="hidden" name="action" value="create_project">

                <div class="form-group">
                    <label for="name">Nom del Projecte *</label>
                    <input type="text" id="name" name="name" required>
                </div>

                <div class="form-group">
                    <label for="description">Descripció</label>
                    <textarea id="description" name="description"></textarea>
                </div>

                <div class="form-group">
                    <label for="client_name">Client</label>
                    <input type="text" id="client_name" name="client_name">
                </div>

                <div class="form-group">
                    <label for="budget_hours">Hores Pressupostades</label>
                    <input type="number" id="budget_hours" name="budget_hours"
                           value="0" min="0" step="0.5">
                </div>

                <div class="form-group">
                    <label for="start_date">Data d'Inici</label>
                    <input type="date" id="start_date" name="start_date"
                           value="<?php echo date('Y-m-d'); ?>">
                </div>

                 <div class="form-group">
                     <label for="end_date">Data de Fi</label>
                     <input type="date" id="end_date" name="end_date">
                 </div>

                 <div class="form-group">
                     <label for="assigned_user">Assignar a Usuari</label>
                     <select id="assigned_user" name="assigned_user">
                         <option value="">-- Sense assignar --</option>
                         <?php foreach ($users as $u): ?>
                         <option value="<?php echo $u['id']; ?>">
                             <?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?>
                             (<?php echo $u['role']; ?>)
                         </option>
                         <?php endforeach; ?>
                     </select>
                 </div>

                 <div class="form-actions">
                    <button type="button" class="btn" onclick="closeModal()">Cancel·lar</button>
                    <button type="submit" class="btn btn-primary">Crear Projecte</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('projectModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('projectModal').classList.remove('active');
        }

        // Tancar modal amb ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Tancar modal fent click fora
        document.getElementById('projectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>