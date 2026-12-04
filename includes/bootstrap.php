<?php
declare(strict_types=1);

// La sesión conserva el token del formulario y el aviso de venta registrada.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
date_default_timezone_set('America/Mexico_City');

// Abre la conexión una sola vez por solicitud y reutiliza el objeto PDO.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $config = require __DIR__ . '/../config/database.php';
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['database']);
        try {
            // PDO lanza excepciones ante errores y utiliza consultas preparadas nativas.
            $pdo = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('No fue posible conectar con MySQL. Revisa config/database.php y que WampServer esté iniciado.');
        }
    }
    return $pdo;
}

// Escapa texto antes de insertarlo en HTML para evitar código no deseado.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Da formato de moneda a importes mostrados en pantalla.
function money($value): string
{
    return '$' . number_format((float) $value, 2, '.', ',');
}

// Genera un token por sesión para verificar el origen del formulario de venta.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id_usuario, nombre, usuario, rol FROM usuarios WHERE id_usuario = ? AND activo = 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}
function require_login(): array
{
    $user = current_user();
    if (!$user) { unset($_SESSION['user_id']); header('Location: login.php'); exit; }
    return $user;
}
function require_admin(): array
{
    $user = require_login();
    if ($user['rol'] !== 'administrador') { http_response_code(403); exit('No tienes permiso para acceder a esta página.'); }
    return $user;
}
function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) { http_response_code(403); exit('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.'); }
}
