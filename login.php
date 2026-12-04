<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) { header('Location: ' . (current_user()['rol'] === 'administrador' ? 'index.php' : 'venta.php')); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = $_POST['usuario'] ?? '';
    $password = $_POST['contrasena'] ?? '';
    if (is_string($username) && is_string($password) && strlen($username) <= 50 && strlen($password) <= 255) {
        $stmt = db()->prepare('SELECT id_usuario, contrasena, rol FROM usuarios WHERE usuario = ? AND activo = 1');
        $stmt->execute([trim($username)]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['contrasena'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id_usuario'];
            unset($_SESSION['csrf']);
            header('Location: ' . ($user['rol'] === 'administrador' ? 'index.php' : 'venta.php'));
            exit;
        }
    }
    $error = 'Usuario o contraseña incorrectos, o usuario inactivo.';
}
$title = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<div class="login-panel panel"><h1>Iniciar sesión</h1><p>Ingresa tus datos para acceder al sistema.</p>
<?php if ($error): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label for="usuario">Usuario</label><input id="usuario" name="usuario" maxlength="50" autocomplete="username" required>
<label for="contrasena">Contraseña</label><input id="contrasena" name="contrasena" type="password" maxlength="255" autocomplete="current-password" required>
<button class="button" type="submit">Entrar</button></form></div>
<?php require __DIR__ . '/includes/footer.php'; ?>