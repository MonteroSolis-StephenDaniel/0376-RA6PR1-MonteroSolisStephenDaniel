<?php
/**
 * Pàgina de reports i informes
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

// Obtenir paràmetres de filtre
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$projectFilter = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;

// Obtenir projectes disponibles
if (hasRole(['admin', 'manager'])) {
    $availableProjects = getAllActiveProjects();
} else {
    $availableProjects = getUserProjects($userId);
}

// Obtenir dades per als reports
$reportData = [];

// Report: Hores per usuari (només admin/manager)
if (hasRole(['admin', 'manager'])) {
    try {
        $sql = "SELECT u.id, u.first_name, u.last_name, u.email, d.name as department,
                       SUM(TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes) / 60 as total_hours,
                       COUNT(DISTINCT te.entry_date) as days_worked
                FROM users u
                LEFT JOIN departments d ON u.department_id = d.id
                LEFT JOIN time_entries te ON u.id = te.user_id
                    AND te.clock_out IS NOT NULL
                    AND te.entry_date BETWEEN :start_date AND :end_date
                WHERE u.is_active = 1";

        if (!empty($projectFilter)) {
            $sql .= " AND te.project_id = :project_id";
        }

        $sql .= " GROUP BY u.id ORDER BY total_hours DESC";

        $params = [':start_date' => $startDate, ':end_date' => $endDate];
        if (!empty($projectFilter)) {
            $params[':project_id'] = $projectFilter;
        }

        $stmt = executeQuery($sql, $params);
        $userReports = $stmt->fetchAll();
    } catch (Exception $e) {
        $userReports = [];
    }

    // Report: Hores per projecte
    try {
        $sql = "SELECT p.id, p.name, p.budget_hours,
                       COALESCE(SUM(TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes) / 60, 0) as total_hours,
                       COUNT(DISTINCT te.user_id) as users_count
                FROM projects p
                LEFT JOIN time_entries te ON p.id = te.project_id
                    AND te.clock_out IS NOT NULL
                    AND te.entry_date BETWEEN :start_date AND :end_date
                WHERE p.status = 'active'
                GROUP BY p.id ORDER BY total_hours DESC";

        $stmt = executeQuery($sql, [':start_date' => $startDate, ':end_date' => $endDate]);
        $projectReports = $stmt->fetchAll();
    } catch (Exception $e) {
        $projectReports = [];
    }
} else {
    // Report personal de l'empleat
    try {
        $sql = "SELECT te.entry_date, p.name as project_name,
                       te.clock_in, te.clock_out, te.break_minutes,
                       TIMESTAMPDIFF(MINUTE, te.clock_in, te.clock_out) - te.break_minutes as minutes_worked
                FROM time_entries te
                LEFT JOIN projects p ON te.project_id = p.id
                WHERE te.user_id = :user_id
                    AND te.clock_out IS NOT NULL
                    AND te.entry_date BETWEEN :start_date AND :end_date";

        if (!empty($projectFilter)) {
            $sql .= " AND te.project_id = :project_id";
        }

        $sql .= " ORDER BY te.entry_date DESC, te.clock_in DESC";

        $params = [':user_id' => $userId, ':start_date' => $startDate, ':end_date' => $endDate];
        if (!empty($projectFilter)) {
            $params[':project_id'] = $projectFilter;
        }

        $stmt = executeQuery($sql, $params);
        $myEntries = $stmt->fetchAll();
    } catch (Exception $e) {
        $myEntries = [];
    }
}

// Calcular totals
$totalHours = 0;
if (hasRole(['admin', 'manager']) && !empty($userReports)) {
    foreach ($userReports as $report) {
        $totalHours += $report['total_hours'];
    }
} elseif (!hasRole(['admin', 'manager']) && !empty($myEntries)) {
    foreach ($myEntries as $entry) {
        $totalHours += $entry['minutes_worked'] / 60;
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes - Time Tracking</title>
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
        }
        .filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-end;
            margin-bottom: 1.5rem;
        }
        .filters .form-group {
            flex: 1;
            min-width: 150px;
        }
        .filters label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-size: 0.9rem;
        }
        .filters input,
        .filters select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.9rem;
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
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 1rem;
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
        .chart-container {
            margin: 2rem 0;
            height: 300px;
        }
        .hours-breakdown {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }
        .breakdown-item {
            flex: 1;
            min-width: 200px;
        }
        .breakdown-item h4 {
            color: #666;
            margin-bottom: 0.5rem;
        }
        .breakdown-item .value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        @media print {
            .navbar, .nav-menu, .filters, .btn {
                display: none;
            }
            .section {
                box-shadow: none;
                border: 1px solid #ddd;
            }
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
            <a href="proyectos.php">📁 Projectes</a>
            <a href="reports.php" class="active">📈 Informes</a>
            <?php if (hasRole(['admin', 'manager'])): ?>
                <a href="admin.php">⚙️ Administració</a>
            <?php endif; ?>
        </div>

        <!-- Filtres -->
        <div class="section">
            <h2>🔍 Filtres</h2>
            <form method="GET" action="reports.php" class="filters">
                <div class="form-group">
                    <label for="start_date">Data Inici:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="form-group">
                    <label for="end_date">Data Fi:</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="form-group">
                    <label for="project_id">Projecte:</label>
                    <select id="project_id" name="project_id">
                        <option value="0">Tots els projectes</option>
                        <?php foreach ($availableProjects as $project): ?>
                            <option value="<?php echo $project['id']; ?>"
                                    <?php echo $projectFilter == $project['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($project['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                </div>
            </form>
        </div>

        <!-- Estadístiques generals -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="value"><?php echo number_format($totalHours, 2); ?>h</div>
                <div class="label">Hores Totals</div>
            </div>
            <?php if (hasRole(['admin', 'manager'])): ?>
            <div class="stat-card">
                <div class="value"><?php echo count($userReports ?? []); ?></div>
                <div class="label">Usuaris Actius</div>
            </div>
            <div class="stat-card">
                <div class="value"><?php echo count($projectReports ?? []); ?></div>
                <div class="label">Projectes Actius</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Reports per admin/manager -->
        <?php if (hasRole(['admin', 'manager'])): ?>

        <!-- Report per usuari -->
        <div class="section">
            <h2>👥 Hores per Usuari</h2>
            <?php if (empty($userReports)): ?>
                <p>No hi ha dades disponibles per al període seleccionat.</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Usuari</th>
                        <th>Departament</th>
                        <th>Dies Treballats</th>
                        <th>Hores Totals</th>
                        <th>Mitjana Diària</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userReports as $report): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($report['first_name'] . ' ' . $report['last_name']); ?>
                            <br><small style="color: #666;"><?php echo htmlspecialchars($report['email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($report['department'] ?? '---'); ?></td>
                        <td><?php echo $report['days_worked']; ?></td>
                        <td><strong><?php echo number_format($report['total_hours'], 2); ?>h</strong></td>
                        <td>
                            <?php
                            $avg = $report['days_worked'] > 0 ? $report['total_hours'] / $report['days_worked'] : 0;
                            echo number_format($avg, 2) . 'h';
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Report per projecte -->
        <div class="section">
            <h2>📁 Hores per Projecte</h2>
            <?php if (empty($projectReports)): ?>
                <p>No hi ha dades disponibles per al període seleccionat.</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Projecte</th>
                        <th>Usuaris</th>
                        <th>Hores Utilitzades</th>
                        <th>Pressupost</th>
                        <th>% Utilitzat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projectReports as $report): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($report['name']); ?></td>
                        <td><?php echo $report['users_count']; ?></td>
                        <td><strong><?php echo number_format($report['total_hours'], 2); ?>h</strong></td>
                        <td><?php echo number_format($report['budget_hours'] ?? 0, 2); ?>h</td>
                        <td>
                            <?php if (($report['budget_hours'] ?? 0) > 0): ?>
                                <?php
                                $percent = min(100, ($report['total_hours'] / $report['budget_hours']) * 100);
                                $overClass = $report['total_hours'] > $report['budget_hours'] ? 'over' : '';
                                ?>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div class="progress-bar" style="flex: 1;">
                                        <div class="progress <?php echo $overClass; ?>"
                                             style="width: <?php echo $percent; ?>%"></div>
                                    </div>
                                    <span><?php echo number_format($percent, 1); ?>%</span>
                                </div>
                            <?php else: ?>
                                ---
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <?php else: ?>

        <!-- Report personal per empleat -->
        <div class="section">
            <h2>📋 El Meu Report Personal</h2>

            <div class="hours-breakdown">
                <div class="breakdown-item">
                    <h4>Hores Totals</h4>
                    <div class="value"><?php echo number_format($totalHours, 2); ?>h</div>
                </div>
                <div class="breakdown-item">
                    <h4>Dies Treballats</h4>
                    <div class="value"><?php echo count(array_unique(array_column($myEntries ?? [], 'entry_date'))); ?></div>
                </div>
                <div class="breakdown-item">
                    <h4>Mitjana Diària</h4>
                    <div class="value">
                        <?php
                        $days = count(array_unique(array_column($myEntries ?? [], 'entry_date')));
                        $avg = $days > 0 ? $totalHours / $days : 0;
                        echo number_format($avg, 2) . 'h';
                        ?>
                    </div>
                </div>
            </div>

            <h3 style="margin-top: 2rem; margin-bottom: 1rem;">Detall de Fitxatges</h3>
            <?php if (empty($myEntries)): ?>
                <p>No hi ha dades disponibles per al període seleccionat.</p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Projecte</th>
                        <th>Entrada</th>
                        <th>Sortida</th>
                        <th>Descans</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myEntries as $entry): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($entry['entry_date'])); ?></td>
                        <td><?php echo htmlspecialchars($entry['project_name'] ?? '---'); ?></td>
                        <td><?php echo date('H:i', strtotime($entry['clock_in'])); ?></td>
                        <td><?php echo date('H:i', strtotime($entry['clock_out'])); ?></td>
                        <td><?php echo $entry['break_minutes']; ?> min</td>
                        <td><strong><?php echo number_format($entry['minutes_worked'] / 60, 2); ?>h</strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <?php endif; ?>
    </div>

    <script>
        // Opció per imprimir report
        window.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>