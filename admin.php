<?php
// admin.php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: profile.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';

        if ($name && $email && $password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $hash, $role]);
            $_SESSION['msg'] = 'Usuario creado exitosamente';
        }
    } elseif ($action === 'delete_user') {
        $id = $_POST['id'] ?? '';
        if ($id && $id != $_SESSION['user_id']) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id=?');
            $stmt->execute([$id]);
            $_SESSION['msg'] = 'Usuario eliminado de manera permanente';
        }
    } elseif ($action === 'create_plan') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '0';
        $duration = $_POST['duration_months'] ?? 1;

        if ($title && $slug && $price) {
            $stmt = $pdo->prepare('INSERT INTO plans (title, slug, description, price, duration_months) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$title, $slug, $description, $price, $duration]);
            $_SESSION['msg'] = 'Plan integrado con éxito';
        }
    } elseif ($action === 'delete_plan') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM plans WHERE id=?');
            $stmt->execute([$id]);
            $_SESSION['msg'] = 'Plan removido del catálogo';
        }
    } elseif ($action === 'assign_plan') {
        $userId = $_POST['user_id'] ?? '';
        $planId = $_POST['plan_id'] ?? '';
        if ($userId && $planId) {
            $plan = $pdo->prepare('SELECT duration_months, price FROM plans WHERE id = ?');
            $plan->execute([$planId]);
            $pData = $plan->fetch();

            if ($pData) {
                $starts = date('Y-m-d');
                $ends = date('Y-m-d', strtotime("+{$pData['duration_months']} months"));
                
                $insSub = $pdo->prepare('INSERT INTO subscriptions (user_id, plan_id, status, starts_at, ends_at) VALUES (?, ?, "active", ?, ?)');
                $insSub->execute([$userId, $planId, $starts, $ends]);

                $insPay = $pdo->prepare('INSERT INTO payments (user_id, amount, status) VALUES (?, ?, "completed")');
                $insPay->execute([$userId, $pData['price']]);
                
                $_SESSION['msg'] = 'Plan y suscripción asignados correctamente al cliente';
            }
        }
    }
    $redirectMessage = urlencode($_SESSION['msg'] ?? 'Acción realizada correctamente');
    $redirectType = 'success';
    header('Location: admin.php?message=' . $redirectMessage . '&type=' . $redirectType);
    exit;
}

// Lógica de Paginación Avanzada y Búsquedas
$user_search = trim($_GET['user_search'] ?? '');
$plan_search = trim($_GET['plan_search'] ?? '');
$user_page = max(1, (int)($_GET['user_page'] ?? 1));
$plan_page = max(1, (int)($_GET['plan_page'] ?? 1));
$per_page = 5;

// Offset dinámico
$u_offset = ($user_page - 1) * $per_page;
$p_offset = ($plan_page - 1) * $per_page;

// Contar filas totales para cálculos precisos
$u_count_sql = "SELECT COUNT(*) FROM users WHERE full_name LIKE ? OR email LIKE ?";
$u_stmt_c = $pdo->prepare($u_count_sql);
$u_stmt_c->execute(["%$user_search%", "%$user_search%"]);
$total_users = $u_stmt_c->fetchColumn();
$user_pages = max(1, ceil($total_users / $per_page));

$p_count_sql = "SELECT COUNT(*) FROM plans WHERE title LIKE ? OR description LIKE ?";
$p_stmt_c = $pdo->prepare($p_count_sql);
$p_stmt_c->execute(["%$plan_search%", "%$plan_search%"]);
$total_plans = $p_stmt_c->fetchColumn();
$plan_pages = max(1, ceil($total_plans / $per_page));

// Traer subconjuntos paginados
$u_sql = "SELECT id, full_name, email, role, is_active, created_at FROM users WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT $per_page OFFSET $u_offset";
$u_stmt = $pdo->prepare($u_sql);
$u_stmt->execute(["%$user_search%", "%$user_search%"]);
$users = $u_stmt->fetchAll();

$p_sql = "SELECT id, title, slug, description, price, duration_months FROM plans WHERE title LIKE ? OR description LIKE ? ORDER BY id DESC LIMIT $per_page OFFSET $p_offset";
$p_stmt = $pdo->prepare($p_sql);
$p_stmt->execute(["%$plan_search%", "%$plan_search%"]);
$plans = $p_stmt->fetchAll();


$all_plans = $pdo->query('SELECT id, title FROM plans')->fetchAll();

// Métricas globales reales del Dashboard
$active_users = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_active=1')->fetchColumn();
$total_revenue = (float) $pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status="completed"')->fetchColumn();
$total_subs = (int) $pdo->query('SELECT COUNT(*) FROM subscriptions WHERE status="active"')->fetchColumn();

$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | OzunaFitPlans+</title>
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
                <li class="active"><a href="admin.php"><i class="fas fa-users"></i> Panel General</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Vista de Cliente</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <h2>Panel de Administración Global</h2>
                <div style="display:flex; align-items:center; gap:12px; color:#000;">
                    <div><strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong> (Admin)</div>
                </div>
            </header>

            <?php if ($msg): ?>
                <div style="background:#d4edda; color:#155724; padding:15px; border-radius:5px; margin-bottom:20px;"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <section class="metrics-grid">
                <div class="metric-card">
                    <div class="icon-box cyan"><i class="fas fa-user-check"></i></div>
                    <div><h3><?php echo $active_users; ?></h3><p>Usuarios Activos</p></div>
                </div>
                <div class="metric-card">
                    <div class="icon-box green"><i class="fas fa-dollar-sign"></i></div>
                    <div><h3>$<?php echo number_format($total_revenue, 2); ?></h3><p>Caja Total</p></div>
                </div>
                <div class="metric-card">
                    <div class="icon-box orange"><i class="fas fa-bolt"></i></div>
                    <div><h3><?php echo $total_subs; ?></h3><p>Suscripciones Activas</p></div>
                </div>
            </section>

            <section class="table-responsive" style="margin-bottom:30px;">
                <h3>Clientes y Usuarios Registrados</h3>
                <div style="margin-bottom:15px;">
                    <form method="get" style="display:flex; gap:10px;">
                        <input type="text" name="user_search" placeholder="Filtrar por nombre o email..." value="<?php echo htmlspecialchars($user_search); ?>" style="flex:1; padding:8px;">
                        <button type="submit" class="btn-action">Buscar</button>
                        <a href="admin.php" style="padding:8px; background:#bdc3c7; color:black; text-decoration:none; border-radius:4px;">Limpiar</a>
                    </form>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="badge-plan <?php echo $u['role']; ?>"><?php echo $u['role']; ?></span></td>
                            <td><?php echo $u['is_active'] ? '<span class="status active">Activo</span>' : '<span class="status pending">Baja</span>'; ?></td>
                            <td>
                                <a href="edit_user.php?id=<?php echo $u['id']; ?>" class="btn-action" style="background:#f39c12; text-decoration:none; padding:5px 10px; display:inline-block; font-size:13px;">Editar Perfil</a>
                                <a href="profile.php?user_id=<?php echo $u['id']; ?>" class="btn-action" style="background:#3498db; text-decoration:none; padding:5px 10px; display:inline-block; font-size:13px;">Ver Perfil</a>
                                <button class="btn-action" style="background:#9b59b6;" onclick="openPlanModal(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['full_name']); ?>')">+ Asignar Plan</button>
                                <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar cuenta de forma definitiva?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" class="btn-action" style="background:#e74c3c;">Borrar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:10px;">
                    <?php for($i=1; $i<=$user_pages; $i++): ?>
                        <a href="admin.php?user_page=<?php echo $i; ?>&user_search=<?php echo urlencode($user_search); ?>" style="padding:5px 10px; border:1px solid #ccc; text-decoration:none; <?php echo $i==$user_page?'background:#ff6b6b;color:white;':''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
            </section>

            <section class="table-responsive">
                <h3>Catálogo de Planes Disponibles</h3>
                <table>
                    <thead>
                        <tr><th>ID</th><th>Título</th><th>Precio</th><th>Duración</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $p): ?>
                        <tr>
                            <td><?php echo $p['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($p['title']); ?></strong></td>
                            <td>$<?php echo number_format($p['price'], 2); ?></td>
                            <td><?php echo $p['duration_months']; ?> mes(es)</td>
                            <td>
                                <form method="post" style="display:inline;" onsubmit="return confirm('¿Eliminar este plan?')">
                                    <input type="hidden" name="action" value="delete_plan">
                                    <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                    <button type="submit" class="btn-action" style="background:#e74c3c;">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <div id="planModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
        <div style="background:white; padding:25px; border-radius:8px; width:400px; box-sizing:border-box;">
            <h3 id="modalTitle">Asignar Servicio</h3>
            <form method="post">
                <input type="hidden" name="action" value="assign_plan">
                <input type="hidden" name="user_id" id="modalUserId">
                <div style="margin-bottom:15px;">
                    <label>Selecciona el Plan Activo:</label>
                    <select name="plan_id" style="width:100%; padding:8px; margin-top:5px;" required>
                        <?php foreach ($all_plans as $ap): ?>
                            <option value="<?php echo $ap['id']; ?>"><?php echo htmlspecialchars($ap['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn-action" style="width:100%;">Vincular Plan e Iniciar Ciclo</button>
                <button type="button" class="btn-action" style="width:100%; background:#7f8c8d; margin-top:10px;" onclick="document.getElementById('planModal').style.display='none'">Cancelar</button>
            </form>
        </div>
    </div>

    <script>
    function openPlanModal(userId, userName) {
        document.getElementById('modalUserId').value = userId;
        document.getElementById('modalTitle').innerText = 'Asignar Plan a ' + userName;
        document.getElementById('planModal').style.display = 'flex';
    }
    </script>
</body>
</html>