<?php
require_once __DIR__ . '/db.php';

function is_ajax_request(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];

        $redirect = ($user['role'] ?? 'user') === 'admin' ? 'admin.php' : 'profile.php';

        if (is_ajax_request()) {
            echo json_encode(['success' => true, 'redirect' => $redirect]);
            exit;
        }

        header('Location: ' . $redirect);
        exit;
    }

    $message = 'Correo o contraseña incorrectos.';
    if (is_ajax_request()) {
        echo json_encode(['success' => false, 'message' => $message]);
        exit;
    }

    $_SESSION['auth_error'] = $message;
    header('Location: login.php');
    exit;
}

if ($action === 'register') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
        $message = 'Completa todos los campos para crear la cuenta.';
        if (is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }

        $_SESSION['auth_error'] = $message;
        header('Location: login.php');
        exit;
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        $message = 'Ese correo ya está registrado.';
        if (is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => $message]);
            exit;
        }

        $_SESSION['auth_error'] = $message;
        header('Location: login.php');
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, 'user']);

    $userId = (int) $pdo->lastInsertId();
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_role'] = 'user';

    if (is_ajax_request()) {
        echo json_encode(['success' => true, 'redirect' => 'profile.php']);
        exit;
    }

    header('Location: profile.php');
    exit;
}

http_response_code(400);
exit('Acción no válida');
