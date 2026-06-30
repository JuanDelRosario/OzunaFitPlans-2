<?php
// db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbHost = '127.0.0.1';
$dbName = 'OzunaFit2';
$dbUser = 'root';
$dbPass = '';
 
try {
    // 1. Conexión inicial al servidor MySQL
    $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // 2. Asegurar que la base de datos existe y seleccionarla
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `$dbName`;");
    
} catch (Exception $e) {
    http_response_code(500);
    die("Error crítico de conexión o inicialización: " . $e->getMessage());
}

// 3. MIGRACIÓN AUTOMÁTICA: Crear tablas necesarias si no existen estructuralmente
try {
    // Tabla de Usuarios
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('user', 'admin') DEFAULT 'user',
        is_active TINYINT(1) DEFAULT 1,
        weight_kg DECIMAL(5,2) DEFAULT NULL,
        height_cm DECIMAL(5,2) DEFAULT NULL,
        fitness_goal VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );");

    // Tabla de Planes
    $pdo->exec("CREATE TABLE IF NOT EXISTS plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(100) NOT NULL,
        slug VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        duration_months INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );");

    // Tabla de Suscripciones
    $pdo->exec("CREATE TABLE IF NOT EXISTS subscriptions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        plan_id INT NOT NULL,
        status ENUM('active', 'inactive', 'expired') DEFAULT 'active',
        starts_at DATE NOT NULL,
        ends_at DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE
    );");

    // Tabla de Pagos (La que causaba el error de falta de tabla)
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        status ENUM('completed', 'pending', 'failed') DEFAULT 'completed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );");

    // Tabla de Avances Físicos
    $pdo->exec("CREATE TABLE IF NOT EXISTS progress_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        weight DECIMAL(5,2) NOT NULL,
        body_fat DECIMAL(4,1) DEFAULT NULL,
        notes TEXT,
        logged_at DATE NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );");

    // Tabla de Calendarios semanales de rutinas y dietas
    $pdo->exec("CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plan_id INT NOT NULL,
        day_of_week ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo') NOT NULL,
        workout_title VARCHAR(150) NOT NULL,
        workout_details TEXT,
        diet_title VARCHAR(150) NOT NULL,
        diet_details TEXT,
        FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE CASCADE
    );");


} catch (Exception $e) {
    die("Error al construir la estructura automática de tablas: " . $e->getMessage());
}

// 4. Inyección de Administrador por defecto si está vacío
try {
    $adminEmail = 'ozunafit@gmail.com';
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$adminEmail]);
    if (!$stmt->fetch()) {
        $hash = password_hash('ozunafit123', PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $ins->execute(['OzunaFit Admin', $adminEmail, $hash, 'admin']);
    }
} catch (Exception $e) {}

// 5. Inyección de Planes y Rutinas semanales base para el Calendario
function seed_fitness_data($pdo) {
    $stmt = $pdo->query('SELECT COUNT(*) as c FROM plans');
    if ($stmt->fetch()['c'] == 0) {
        $pdo->exec("INSERT INTO plans (title, slug, description, price, duration_months) VALUES 
            ('Plan Entrenamiento', 'plan-entrenamiento', 'Rutinas enfocadas a ganancia de fuerza muscular.', 29.00, 1),
            ('Plan Full: Fit + Dieta', 'plan-full-fit-dieta', 'Entrenamiento avanzado con plan nutricional personalizado.', 49.00, 1)");

        $planId = $pdo->query("SELECT id FROM plans WHERE slug='plan-full-fit-dieta'")->fetchColumn();
        if ($planId) {
            $days = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
            $ins = $pdo->prepare("INSERT INTO schedules (plan_id, day_of_week, workout_title, workout_details, diet_title, diet_details) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($days as $day) {
                if ($day === 'Domingo') {
                    $ins->execute([$planId, $day, 'Descanso Activo', 'Caminata de recuperación y movilidad articular.', 'Nutrición Libre', 'Día balanceado, mantén una buena ingesta de agua.']);
                } else {
                    $ins->execute([$planId, $day, 'Rutina Fuerza Gral - ' . $day, '4 series x 12 repeticiones intensas.', 'Plan Nutricional Completo', '150g de proteína magra, carbohidratos complejos y ensalada verde.']);
                }
            }
        }
    }
}
seed_fitness_data($pdo);
?>