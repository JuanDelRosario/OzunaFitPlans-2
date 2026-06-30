<?php
// edit_user.php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: admin.php');
    exit;
}

$id = $_GET['id'] ?? null;
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();


if (!$user) {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $is_active = (int)$_POST['is_active'];
    $weight = !empty($_POST['weight_kg']) ? $_POST['weight_kg'] : null;
    $height = !empty($_POST['height_cm']) ? $_POST['height_cm'] : null;
    $goal = trim($_POST['fitness_goal']);

    $update = $pdo->prepare('UPDATE users SET full_name=?, email=?, role=?, is_active=?, weight_kg=?, height_cm=?, fitness_goal=? WHERE id=?');
    $update->execute([$name, $email, $role, $is_active, $weight, $height, $goal, $id]);

    $_SESSION['msg'] = 'Usuario actualizado correctamente por el Administrador';
    header('Location: admin.php?message=' . urlencode($_SESSION['msg']) . '&type=success');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Usuario | Gestión Administrativa</title>
    <link rel="stylesheet" href="style.css">
    <script src="alerts.js"></script>
</head>
<body>
    <div style="max-width: 600px; margin: 40px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
        <h2>Editar Información de Usuario (ID: <?php echo $user['id']; ?>)</h2>
        <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 20px;">
        
        <form method="post">
            <div style="margin-bottom: 15px;">
                <label style="display:block; font-weight:bold; margin-bottom:5px;">Nombre Completo</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;" required>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; font-weight:bold; margin-bottom:5px;">Correo Electrónico</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;" required>
            </div>
            <div style="margin-bottom: 15px; display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">Rol del Sistema</label>
                    <select name="role" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;">
                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Usuario Común</option>
                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">Estado de Acceso</label>
                    <select name="is_active" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;">
                        <option value="1" <?php echo $user['is_active'] == 1 ? 'selected' : ''; ?>>Activo / Habilitado</option>
                        <option value="0" <?php echo $user['is_active'] == 0 ? 'selected' : ''; ?>>Inactivo / Suspendido</option>
                    </select>
                </div>
            </div>
            <div style="margin-bottom: 15px; display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">Peso Inicial (Kg)</label>
                    <input type="number" step="0.1" name="weight_kg" value="<?php echo htmlspecialchars($user['weight_kg'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;">
                </div>
                <div>
                    <label style="display:block; font-weight:bold; margin-bottom:5px;">Altura Inicial (cm)</label>
                    <input type="number" step="0.1" name="height_cm" value="<?php echo htmlspecialchars($user['height_cm'] ?? ''); ?>" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;">
                </div>
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-weight:bold; margin-bottom:5px;">Meta Fitness Principal</label>
                <input type="text" name="fitness_goal" value="<?php echo htmlspecialchars($user['fitness_goal'] ?? ''); ?>" placeholder="Ej: Pérdida de grasa, Aumento muscular..." style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;">
            </div>
            
            <button type="submit" class="btn-action" style="background:var(--success); width:100%; padding:12px; font-size:16px;">Guardar Cambios</button>
            <a href="admin.php" style="display:block; text-align:center; color:var(--gray); margin-top:15px; text-decoration:none;">Regresar sin guardar</a>
        </form>
    </div>
</body>
</html>