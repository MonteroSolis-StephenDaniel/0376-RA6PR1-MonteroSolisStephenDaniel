<?php
/**
 * Pàgina de fitxatge d'hores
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

// Processar accions
$message = '';
$messageType = '';

// Obtenir fitxatge actual
$currentClockIn = getCurrentClockIn($userId);

// Processar fitxatge d'entrada
if (isset($_POST['action']) && $_POST['action'] === 'clock_in') {
    $projectId = !empty($_POST['project_id']) ? intval($_POST['project_id']) : null;
    $description = isset($_POST['description']) ? cleanInput($_POST['description']) : '';

    $result = clockIn($userId, $projectId, $description);

    if ($result['success']) {
        $message = $result['message'];
        $messageType = 'success';
        $currentClockIn = getCurrentClockIn($userId); // Actualitzar estat
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Processar fitxatge de sortida
if (isset($_POST['action']) && $_POST['action'] === 'clock_out') {
    $breakMinutes = isset($_POST['break_minutes']) ? intval($_POST['break_minutes']) : 0;

    $result = clockOut($userId, $breakMinutes);

    if ($result['success']) {
        $message = $result['message'] . ' - Hores treballades: ' . $result['hours_worked'] . 'h';
        $messageType = 'success';
        $currentClockIn = null; // Actualitzar estat
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Obtenir projectes de l'usuari
$projects = getUserProjects($userId);

// Obtenir fitxatges recents
$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$todayEntries = getTimeEntries($userId, $today, $today);
$weekEntries = getTimeEntries($userId, $weekStart, $today);

// Calcular hores de la setmana
$weekHours = 0;
foreach ($weekEntries as $entry) {
    if ($entry['clock_out']) {
        $weekHours += ($entry['minutes_worked'] - $entry['break_minutes']) / 60;
    }
}
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fitxatge - Time Tracking</title>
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
            max-width: 1000px;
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
        .clock-form {
            text-align: center;
            padding: 2rem;
        }
        .clock-time {
            font-size: 4rem;
            font-weight: bold;
            color: #333;
            margin: 1rem 0;
        }
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 4px;
            font-size: 1.1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem;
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
        .form-group {
            margin-bottom: 1rem;
            text-align: left;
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
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .form-inline {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }
        .form-inline .form-group {
            flex: 1;
        }
        .entries-table {
            width: 100%;
            border-collapse: collapse;
        }
        .entries-table th,
        .entries-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .entries-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .entries-table tr:hover {
            background-color: #f8f9fa;
        }
        .status-working {
            background-color: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 4px;
            text-align: center;
            margin-bottom: 1rem;
        }
        .status-working .time {
            font-size: 2rem;
            font-weight: bold;
        }
        .stats-row {
            display: flex;
            gap: 2rem;
            margin-bottom: 1rem;
        }
        .stat-item {
            text-align: center;
        }
        .stat-item .value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #007bff;
        }
        .stat-item .label {
            color: #666;
            font-size: 0.9rem;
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
            <a href="fichaje.php" class="active">⏰ Fitxatge</a>
            <a href="proyectos.php">📁 Projectes</a>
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

        <!-- Estat actual -->
        <?php if ($currentClockIn): ?>
        <div class="status-working">
            <h3>⏰ Estàs treballant des de les <?php echo date('H:i', strtotime($currentClockIn['clock_in'])); ?></h3>
            <div class="time" id="working-time">00:00:00</div>
            <?php if ($currentClockIn['project_name']): ?>
                <p>Projecte: <?php echo htmlspecialchars($currentClockIn['project_name']); ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Formulario de fitxatge -->
        <div class="section">
            <h2>📝 Registrar Temps</h2>

            <?php if (!$currentClockIn): ?>
                <!-- Formulario d'entrada -->
                <form method="POST" action="fichaje.php" class="clock-form">
                    <input type="hidden" name="action" value="clock_in">

                    <div class="form-group" style="max-width: 400px; margin: 0 auto;">
                        <label for="project_id">Projecte (opcional):</label>
                        <select name="project_id" id="project_id">
                            <option value="">-- Cap projecte específic --</option>
                            <?php foreach ($projects as $project): ?>
                            <option value="<?php echo $project['id']; ?>">
                                <?php echo htmlspecialchars($project['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="max-width: 400px; margin: 1rem auto;">
                        <label for="description">Descripció de la tasca (opcional):</label>
                        <textarea name="description" id="description" placeholder="Què vas a fer?"></textarea>
                    </div>

                    <button type="submit" class="btn btn-success">
                        ⏰ Fitxar Entrada
                    </button>
                </form>
            <?php else: ?>
                <!-- Formulario de sortida -->
                <form method="POST" action="fichaje.php" class="clock-form">
                    <input type="hidden" name="action" value="clock_out">

                    <div class="form-inline" style="max-width: 400px; margin: 0 auto;">
                        <div class="form-group">
                            <label for="break_minutes">Minuts de descans:</label>
                            <input type="number" name="break_minutes" id="break_minutes"
                                   value="0" min="0" max="480">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-danger">
                        🚪 Fitxar Sortida
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Estadístiques del dia -->
        <div class="section">
            <h2>📊 Estadístiques</h2>
            <div class="stats-row">
                <div class="stat-item">
                    <div class="value"><?php echo count($todayEntries); ?></div>
                    <div class="label">Fitxatges avui</div>
                </div>
                <div class="stat-item">
                    <div class="value"><?php echo number_format($weekHours, 2); ?>h</div>
                    <div class="label">Hores aquesta setmana</div>
                </div>
                <div class="stat-item">
                    <div class="value"><?php echo count($weekEntries); ?></div>
                    <div class="label">Dies treballats (setmana)</div>
                </div>
            </div>
        </div>

        <!-- Fitxatges d'avui -->
        <div class="section">
            <h2>📋 Fitxatges d'Avui</h2>
            <?php if (empty($todayEntries)): ?>
                <p>No hi ha fitxatges registrats avui.</p>
            <?php else: ?>
            <table class="entries-table">
                <thead>
                    <tr>
                        <th>Hora Entrada</th>
                        <th>Hora Sortida</th>
                        <th>Descans</th>
                        <th>Total</th>
                        <th>Projecte</th>
                        <th>Descripció</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($todayEntries as $entry): ?>
                    <tr>
                        <td><?php echo date('H:i', strtotime($entry['clock_in'])); ?></td>
                        <td>
                            <?php echo $entry['clock_out'] ? date('H:i', strtotime($entry['clock_out'])) : '---'; ?>
                        </td>
                        <td><?php echo $entry['break_minutes']; ?> min</td>
                        <td>
                            <?php
                            if ($entry['clock_out']) {
                                $total = ($entry['minutes_worked'] - $entry['break_minutes']) / 60;
                                echo number_format($total, 2) . 'h';
                            } else {
                                echo '---';
                            }
                            ?>
                        </td>
                        <td><?php echo $entry['project_name'] ? htmlspecialchars($entry['project_name']) : '---'; ?></td>
                        <td><?php echo htmlspecialchars($entry['description'] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Fitxatges de la setmana -->
        <div class="section">
            <h2>📋 Fitxatges de la Setmana</h2>
            <?php if (empty($weekEntries)): ?>
                <p>No hi ha fitxatges registrats aquesta setmana.</p>
            <?php else: ?>
            <table class="entries-table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Entrada</th>
                        <th>Sortida</th>
                        <th>Descans</th>
                        <th>Total</th>
                        <th>Projecte</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($weekEntries as $entry): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($entry['entry_date'])); ?></td>
                        <td><?php echo date('H:i', strtotime($entry['clock_in'])); ?></td>
                        <td>
                            <?php echo $entry['clock_out'] ? date('H:i', strtotime($entry['clock_out'])) : '---'; ?>
                        </td>
                        <td><?php echo $entry['break_minutes']; ?> min</td>
                        <td>
                            <?php
                            if ($entry['clock_out']) {
                                $total = ($entry['minutes_worked'] - $entry['break_minutes']) / 60;
                                echo number_format($total, 2) . 'h';
                            } else {
                                echo '---';
                            }
                            ?>
                        </td>
                        <td><?php echo $entry['project_name'] ? htmlspecialchars($entry['project_name']) : '---'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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