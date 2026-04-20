<?php
/**
 * Dashboard principal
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

// Obtenir fitxatge actual (si està treballant)
$currentClockIn = getCurrentClockIn($userId);

// Obtenir hores treballades aquest mes
$startDate = date('Y-m-01');
$endDate = date('Y-m-d');
$hoursThisMonth = getUserHoursByPeriod($userId, $startDate, $endDate);

// Obtenir alertes
$alerts = getUserAlerts($userId, 5);
$unreadAlerts = getUnreadAlertsCount($userId);

// Obtenir projectes de l'usuari
$projects = getUserProjects($userId);

// Missatge de benvinguda
$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Time Tracking</title>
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
        .navbar .user-info span {
            color: #adb5bd;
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
        .welcome-message {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .welcome-message h2 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        .welcome-message p {
            color: #666;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #007bff;
        }
        .stat-card h3 {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
        }
        .stat-card.warning {
            border-left-color: #ffc107;
        }
        .stat-card.danger {
            border-left-color: #dc3545;
        }
        .stat-card.success {
            border-left-color: #28a745;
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
        }
        .clock-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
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
        .btn-success:hover {
            background-color: #218838;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        .alert {
            padding: 0.75rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .project-list {
            list-style: none;
        }
        .project-list li {
            padding: 0.75rem;
            border-bottom: 1px solid #f4f4f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .project-list li:last-child {
            border-bottom: none;
        }
        .project-list .project-name {
            font-weight: bold;
            color: #333;
        }
        .project-list .project-info {
            color: #666;
            font-size: 0.9rem;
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
        .status-badge.on_hold {
            background-color: #fff3cd;
            color: #856404;
        }
        .working-indicator {
            background-color: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .working-indicator .time {
            font-size: 1.5rem;
            font-weight: bold;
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
        .nav-menu a:hover {
            background-color: #007bff;
            color: white;
        }
        .alert-item {
            padding: 0.75rem;
            border-left: 3px solid #dc3545;
            margin-bottom: 0.5rem;
            background-color: #f8f9fa;
        }
        .alert-item .alert-date {
            color: #666;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>Time Tracking</h1>
        <div class="user-info">
            <span><?php echo htmlspecialchars($user['name']); ?></span>
            <span class="status-badge <?php echo $user['role']; ?>">
                <?php echo ucfirst($user['role']); ?>
            </span>
            <?php if ($unreadAlerts > 0): ?>
                <span style="color: #ffc107;">⚠ <?php echo $unreadAlerts; ?> alertes</span>
            <?php endif; ?>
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
            <?php if (hasRole(['admin', 'manager'])): ?>
                <a href="admin.php">⚙️ Administració</a>
            <?php endif; ?>
        </div>

        <!-- Missatges -->
        <?php if ($success): ?>
            <div class="alert alert-info"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Benvinguda -->
        <div class="welcome-message">
            <h2>Benvingut/da, <?php echo htmlspecialchars($user['name']); ?>!</h2>
            <p>Aquest és el teu tauler de control. Des d'aquí pots gestionar el teu temps i veure els teus projectes.</p>
        </div>

        <!-- Estadístiques -->
        <div class="stats-grid">
            <div class="stat-card success">
                <h3>Hores aquest mes</h3>
                <div class="value"><?php echo number_format($hoursThisMonth, 2); ?>h</div>
            </div>
            <div class="stat-card">
                <h3>Projectes actius</h3>
                <div class="value"><?php echo count($projects); ?></div>
            </div>
            <div class="stat-card <?php echo $currentClockIn ? 'success' : ''; ?>">
                <h3>Estat actual</h3>
                <div class="value"><?php echo $currentClockIn ? 'Treballant' : 'No fitxat'; ?></div>
            </div>
            <?php if ($unreadAlerts > 0): ?>
            <div class="stat-card danger">
                <h3>Alertes pendents</h3>
                <div class="value"><?php echo $unreadAlerts; ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Fitxatge actual -->
        <?php if ($currentClockIn): ?>
        <div class="section">
            <h2>⏰ Fitxatge en curs</h2>
            <div class="working-indicator">
                <div>
                    <strong>Has fitxat a les:</strong> <?php echo date('H:i', strtotime($currentClockIn['clock_in'])); ?>
                    <?php if ($currentClockIn['project_name']): ?>
                        <br><small>Projecte: <?php echo htmlspecialchars($currentClockIn['project_name']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="time" id="working-time">00:00:00</div>
                <a href="fichaje.php?action=clock_out" class="btn btn-danger">Fitxar Sortida</a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Alertes -->
        <?php if (!empty($alerts)): ?>
        <div class="section">
            <h2>⚠️ Alertes Recents</h2>
            <?php foreach ($alerts as $alert): ?>
            <div class="alert-item">
                <strong><?php echo ucfirst(str_replace('_', ' ', $alert['alert_type'])); ?></strong>
                <p><?php echo htmlspecialchars($alert['description']); ?></p>
                <span class="alert-date"><?php echo date('d/m/Y H:i', strtotime($alert['created_at'])); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Projectes -->
        <div class="section">
            <h2>📁 Els meus Projectes</h2>
            <?php if (empty($projects)): ?>
                <p>No tens projectes assignats.</p>
            <?php else: ?>
            <ul class="project-list">
                <?php foreach ($projects as $project): ?>
                <li>
                    <div>
                        <div class="project-name"><?php echo htmlspecialchars($project['name']); ?></div>
                        <div class="project-info">
                            <?php echo htmlspecialchars($project['description']); ?>
                            <?php if ($project['assigned_hours'] > 0): ?>
                                | Hores assignades: <?php echo $project['assigned_hours']; ?>h
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="status-badge <?php echo $project['status']; ?>">
                        <?php echo ucfirst($project['status']); ?>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Relotge per mostrar temps treballat
        <?php if ($currentClockIn): ?>
        const clockInTime = new Date('<?php echo $currentClockIn['clock_in']; ?>');

        function updateWorkingTime() {
            const now = new Date();
            const diff = now - clockInTime;
            const hours = Math.floor(diff / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);

            document.getElementById('working-time').textContent =
                String(hours).padStart(2, '0') + ':' +
                String(minutes).padStart(2, '0') + ':' +
                String(seconds).padStart(2, '0');
        }

        setInterval(updateWorkingTime, 1000);
        updateWorkingTime();
        <?php endif; ?>
    </script>
</body>
</html>