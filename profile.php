<?php
// profile.php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$viewerId = (int) $_SESSION['user_id'];
$viewerRole = $_SESSION['user_role'] ?? 'user';
$requestedUserId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : $viewerId;

if ($requestedUserId !== $viewerId && $viewerRole !== 'admin') {
    header('Location: profile.php');
    exit;
}

$userId = $requestedUserId;
$isOwnProfile = $userId === $viewerId;

// Procesar formulario de actualización rápida de avances desde el perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'log_progress') {
    $weight = (float)$_POST['weight'];
    $fat = !empty($_POST['body_fat']) ? (float)$_POST['body_fat'] : null;
    $notes = trim($_POST['notes']);
    $date = date('Y-m-d');

    $insProg = $pdo->prepare('INSERT INTO progress_logs (user_id, weight, body_fat, notes, logged_at) VALUES (?, ?, ?, ?, ?)');
    $insProg->execute([$userId, $weight, $fat, $notes, $date]);

    // Actualizar también en el perfil general
    $upUser = $pdo->prepare('UPDATE users SET weight_kg = ? WHERE id = ?');
    $upUser->execute([$weight, $userId]);
    
    header('Location: profile.php?message=' . urlencode('Progreso guardado correctamente') . '&type=success');
    exit;
}

// Obtener datos del cliente actual
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userStmt->execute([$userId]);
$userData = $userStmt->fetch();

// Servicios contratados (Suscripciones activas)
$subStmt = $pdo->prepare('
    SELECT s.status, s.starts_at, s.ends_at, p.title, p.price, p.id as plan_id 
    FROM subscriptions s 
    JOIN plans p ON s.plan_id = p.id 
    WHERE s.user_id = ? 
    ORDER BY s.id DESC
');
$subStmt->execute([$userId]);
$activeSubs = $subStmt->fetchAll();

// Historial de métricas registradas (Avances)
$progStmt = $pdo->prepare('SELECT * FROM progress_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 5');
$progStmt->execute([$userId]);
$progressHistory = $progStmt->fetchAll();

// Obtener la planificación del calendario semanal basado en su plan más reciente
$currentPlanId = !empty($activeSubs) ? $activeSubs[0]['plan_id'] : 0;
$scheduleStmt = $pdo->prepare('SELECT * FROM schedules WHERE plan_id = ? ORDER BY FIELD(day_of_week, "Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo")');
$scheduleStmt->execute([$currentPlanId]);
$weeklySchedule = $scheduleStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    
    <meta charset="UTF-8">
    <title>Mi Perfil Fitness | OzunaFitPalns+</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="alerts.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="logo" style="display:flex; align-items:center; justify-content:center; gap:10px; margin-bottom:30px;">
                <img src="Logo.png" alt="Logo OzunaFitPlans" style="height:40px; width:auto;">
                <span>OzunaFitPlans<span>+</span></span>
            </div>
            <ul class="sidebar-menu">
                <?php if ($viewerRole === 'admin'): ?>
                    <li><a href="admin.php"><i class="fas fa-lock"></i> Panel Admin</a></li>
                <?php endif; ?>
                <li class="active"><a href="profile.php"><i class="fas fa-user-gym"></i> <?php echo $isOwnProfile ? 'Mi Perfil' : 'Perfil del Cliente'; ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <h2><?php echo $isOwnProfile ? 'Panel de Control del Atleta' : 'Perfil de ' . htmlspecialchars($userData['full_name']); ?></h2>
                <div style="display:flex; align-items:center; gap:12px;">
                    <div><?php echo $isOwnProfile ? 'Bienvenido' : 'Viendo perfil'; ?>, <strong><?php echo htmlspecialchars($userData['full_name']); ?></strong></div>
                    <a href="logout.php" class="btn-action" style="background:#e74c3c; text-decoration:none; padding:8px 12px; border-radius:4px;">Cerrar sesión</a>
                </div>
            </header>

            <?php if ($viewerRole === 'admin' && !$isOwnProfile): ?>
                <div style="margin-bottom:20px;">
                    <a href="profile.php" class="btn-action" style="background:#3498db; text-decoration:none; padding:8px 12px; border-radius:4px;">Volver a mi perfil</a>
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px;">
                <div class="card-profile">
                    <h3><i class="fas fa-dumbbell" style="color:var(--primary);"></i> Servicios Contratados</h3>
                    <?php if (empty($activeSubs)): ?>
                        <p style="color:var(--gray);">No posees planes activos en este periodo. Contacta al administrador.</p>
                    <?php else: ?>
                        <?php foreach ($activeSubs as $sub): ?>
                            <div style="background:#f8f9fa; padding:15px; border-left:5px solid var(--success); margin-bottom:10px; border-radius:4px;">
                                <div style="display:flex; justify-content:space-between; font-weight:bold;">
                                    <span><?php echo htmlspecialchars($sub['title']); ?></span>
                                    <span style="color:var(--success);"><?php echo strtoupper($sub['status']); ?></span>
                                </div>
                                <small style="display:block; margin-top:5px; color:var(--gray);">
                                    Periodo de Cobertura: <strong><?php echo date('d/m/Y', strtotime($sub['starts_at'])); ?></strong> al <strong><?php echo date('d/m/Y', strtotime($sub['ends_at'])); ?></strong>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($isOwnProfile): ?>
                <div class="card-profile">
                    <h3>Registrar Peso Hoy</h3>
                    <form method="post">
                        <input type="hidden" name="action" value="log_progress">
                        <input type="number" step="0.1" name="weight" placeholder="Peso actual (Kg)" style="width:100%; padding:8px; margin-bottom:10px; box-sizing:border-box;" required>
                        <input type="number" step="0.1" name="body_fat" placeholder="% Grasa Corporal (Opcional)" style="width:100%; padding:8px; margin-bottom:10px; box-sizing:border-box;">
                        <textarea name="notes" placeholder="Notas sobre fatiga o sensaciones..." rows="2" style="width:100%; padding:8px; margin-bottom:10px; box-sizing:border-box;"></textarea>
                        <button type="submit" class="btn-action" style="width:100%; background:var(--primary);">Guardar Control</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="card-profile">
                    <h3>Vista de Administrador</h3>
                    <p style="color:var(--gray);">Estás revisando el perfil de este cliente desde el rol de administrador. Puedes volver a tu propio perfil en cualquier momento.</p>
                </div>
                <?php endif; ?>
            </div>

            <div class="card-profile" style="margin-bottom:35px;">
                <h3><i class="fas fa-chart-line" style="color:#0bc4e2;"></i> Mi Historial de Evolución Física</h3>
                <div class="table-responsive" style="padding:0; box-shadow:none;">
                    <table>
                        <thead>
                            <tr><th>Fecha de Registro</th><th>Peso Corporal</th><th>Grasa Estimada</th><th>Anotaciones del día</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($progressHistory)): ?>
                                <tr><td colspan="4" style="color:var(--gray); text-align:center;">Aún no has registrado tus evoluciones periódicas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($progressHistory as $ph): ?>
                                <tr>
                                    <td><strong><?php echo date('d/m/Y', strtotime($ph['logged_at'])); ?></strong></td>
                                    <td><?php echo $ph['weight']; ?> Kg</td>
                                    <td><?php echo $ph['body_fat'] ? $ph['body_fat'].'%' : 'No medido'; ?></td>
                                    <td><?php echo htmlspecialchars($ph['notes']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-profile">
                <h3><i class="fas fa-calendar-alt" style="color:var(--primary)"></i> Planificación Semanal Integrada (Rutinas y Dietas)</h3>
                <p style="font-size:14px; color:var(--gray);">Sigue de manera estricta los requerimientos asignados por tu entrenador asignado al plan contratado actualmente:</p>
                
                <?php if (empty($weeklySchedule)): ?>
                    <div style="background:#fff3cd; color:#856404; padding:15px; border-radius:5px; margin-top:15px;">
                        El plan que tienes contratado actualmente no cuenta con rutinas o dietas cargadas en su calendario.
                    </div>
                <?php else: ?>
                    <div class="calendar-grid">
                        <?php foreach ($weeklySchedule as $day): ?>
                            <div class="calendar-day-card">
                                <h4><?php echo $day['day_of_week']; ?></h4>
                                <div style="margin-bottom:10px; font-size:14px;">
                                    <strong><i class="fas fa-dumbbell" style="color:#2c3e50;"></i> Ejercicio:</strong><br>
                                    <span style="color:#2980b9; font-weight:500;"><?php echo htmlspecialchars($day['workout_title']); ?></span><br>
                                    <small style="color:var(--gray);"><?php echo htmlspecialchars($day['workout_details']); ?></small>
                                </div>
                                <div style="font-size:14px; border-top:1px dashed #eee; padding-top:8px;">
                                    <strong><i class="fas fa-apple-alt" style="color:#e74c3c;"></i> Nutrición:</strong><br>
                                    <span style="color:#27ae60; font-weight:500;"><?php echo htmlspecialchars($day['diet_title']); ?></span><br>
                                    <small style="color:var(--gray);"><?php echo htmlspecialchars($day['diet_details']); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>