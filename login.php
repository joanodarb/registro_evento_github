<?php
define('ABSPATH', true);
require_once 'includes/init.php';

$response = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (empty($username) || empty($password)) {
        $response = ['success' => false, 'message' => 'Usuario y contraseña son obligatorios.'];
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, user_name, password, id_nivel_acceso FROM usuarios WHERE user_name = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['user_name'];
                $_SESSION['user_role'] = $user['id_nivel_acceso'];

                header('Location: panel.php');
                exit();
            } else {
                $response = ['success' => false, 'message' => 'Credenciales inválidas.'];
            }
        } catch (PDOException $e) {
            error_log("Error al iniciar sesión: " . $e->getMessage());
            $response = ['success' => false, 'message' => 'Error al iniciar sesión.'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - <?= APP_NAME ?></title>
    <link rel="icon" href="<?= APP_URL ?>assets/images/favicon.png" type="image/png">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= APP_URL ?>assets/css/login.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <img src="<?= APP_URL ?>assets/images/logo.png" alt="Logo <?= APP_NAME ?>">
            <h1><?= APP_NAME ?></h1>
        </div>

        <?php if (!empty($response)): ?>
            <div class="alert <?= $response['success'] ? 'success' : 'error' ?>">
                <?= $response['message'] ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Usuario:</label>
            <input type="text" name="username" placeholder="Ingresa tu usuario" required>

            <label>Contraseña:</label>
            <div class="password-container">
                <input type="password" name="password" id="password" placeholder="Ingresa tu contraseña" required>
                <span toggle="#password" class="toggle-password">👁️</span>
            </div>

            <button type="submit">Iniciar Sesión</button>
        </form>

        <a href="<?= APP_URL ?>index.php" class="footer-link">← Volver al inicio</a>
    </div>

    <!-- Script para ver/ocultar contraseña -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.toggle-password').forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    const input = document.querySelector(this.getAttribute('toggle'));
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);
                    this.textContent = type === 'password' ? '👁️' : '🙈';
                });
            });
        });
    </script>
</body>
</html>