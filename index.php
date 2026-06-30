<?php require_once __DIR__ . '/db.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OzunaFitPlans+ | Tu Cambio Empieza Hoy</title>
    <link rel="icon" href="Logo.png" type="image/png">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    

    <!-- NAV BAR -->
    <header>
        <div class="container nav-container">
            <div class="logo">
                <img src="Logo.png" alt="Logo OzunaFitPlans" class="logo-image">
                <span class="logo-text">OzunaFitPlans<span>+</span></span>
            </div>
            <nav>
                <ul class="nav-links">
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#planes">Planes</a></li>
                    <li><a href="#login" id="nav-login">Iniciar Sesión</a></li>
                    <li><a href="#contacto" class="btn-nav">Empezar Ahora</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section id="inicio" class="hero">
        <div class="container hero-content">
            <h1>Transforma tu cuerpo.<br>Domina tu mente.</h1>
            <p>Planes de entrenamiento y dietas 100% personalizados según tus objetivos. Entrenar nunca fue tan eficiente.</p>
            <div class="hero-buttons">
                <a href="#planes" class="btn-primary">Ver Planes</a>
                <a href="#" class="btn-secondary" id="hero-register">Crear Cuenta</a>
            </div>
        </div>
    </section>

   
    <!-- SECCIÓN DE AUTENTICACIÓN (LOGIN / REGISTRO) -->
    <section id="auth-section" class="auth-container hidden">
        <div class="auth-box">
            <div class="auth-tabs">
                <button id="tab-login" class="tab-btn active">Iniciar Sesión</button>
                <button id="tab-register" class="tab-btn">Registrarse</button>
            </div>

            <!-- Formulario Login -->
            <form id="login-form" class="auth-form" method="post" action="auth.php">
                <h2>Bienvenido de vuelta</h2>
                <input type="hidden" name="action" value="login">
                <input type="email" id="login-email" name="email" placeholder="Correo Electrónico" required>
                <input type="password" id="login-pass" name="password" placeholder="Contraseña" required>
                <button type="submit" class="btn-primary bulk-btn">Ingresar</button>
                <p class="demo-hint">* Tip: Usa <strong>ozunafit@gmail.com</strong> y clave <strong>ozunafit123</strong> para ir al panel.</p>
            </form>

            <!-- Formulario Registro -->
            <form id="register-form" class="auth-form hidden" method="post" action="auth.php">
                <h2>Comienza tu aventura</h2>
                <input type="hidden" name="action" value="register">
                <input type="text" name="name" placeholder="Nombre Completo" required>
                <input type="email" name="email" placeholder="Correo Electrónico" required>
                <input type="password" name="password" placeholder="Contraseña Nueva" required>
                <div class="checkbox-group">
                    <input type="checkbox" id="terms" required>
                    <label for="terms">Acepto los términos y condiciones de salud</label>
                </div>
                <button type="submit" class="btn-primary bulk-btn">Crear mi Cuenta Fit</button>
            </form>
        </div>
    </section>

    <!-- BENEFICIOS -->
    <section class="features container">
        <div class="feature-card">
            <img src="https://images.unsplash.com/photo-1517838277536-f5f99be501cd?q=80&w=600&auto=format&fit=crop" alt="Entrenamiento">
            <h3>Rutinas a Medida</h3>
            <p>Ya sea en casa o en el gimnasio, adaptamos cada ejercicio a tu nivel y equipamiento disponible.</p>
        </div>
        <div class="feature-card">
            <img src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=600&auto=format&fit=crop" alt="Nutrición Saludable">
            <h3>Planes Nutricionales</h3>
            <p>Comida saludable, rica y sin pasar hambre. Macros calculados exactamente para tu meta.</p>
        </div>
    </section>

    <!-- PLANES DE PRECIOS -->
    <section id="planes" class="plans-section">
        <div class="container">
            <h2 class="section-title">Elige tu Plan de Acción</h2>
            <div class="plans-grid">
                <div class="plan-card">
                    <h3>Plan Entrenamiento</h3>
                    <div class="price">$29<span>/mes</span></div>
                    <button class="btn-plan open-modal" data-plan="Plan Entrenamiento">Seleccionar</button>
                </div>
                <div class="plan-card popular">
                    <div class="badge">Más Vendido</div>
                    <h3>Plan Full: Fit + Dieta</h3>
                    <div class="price">$49<span>/mes</span></div>
                    <button class="btn-plan open-modal" data-plan="Plan Full: Fit + Dieta">Seleccionar</button>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL DE COMPRA -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>¡Estás a un paso de tu cambio!</h2>
            <p>Has seleccionado: <strong id="selected-plan-name">Ninguno</strong></p>
            <form id="checkout-form">
                <input type="text" name="name" placeholder="Tu Nombre Completo" required>
                <input type="email" name="email" placeholder="Tu Correo Electrónico" required>
                <button type="submit" class="btn-primary">Proceder al Pago</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 OzunaFitPlans+. Todos los derechos reservados.</p>
    </footer>

    <script src="calorie-calculator.js"></script>
    <script src="script.js"></script>
</body>
</html>
