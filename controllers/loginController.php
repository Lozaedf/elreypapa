<?php
/**
 * Controlador de Login
 * El Rey Papas
 */

$error = '';
$success = '';

// Procesar logout si viene de esa ruta
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: ?slug=login&msg=logout_success");
    exit;
}

// Mensaje de logout exitoso
if (isset($_GET['msg']) && $_GET['msg'] === 'logout_success') {
    $success = 'Sesión cerrada correctamente';
}

// Procesar formulario de login
if (isset($_POST['btn_login'])) {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($usuario) || empty($password)) {
        $error = 'Por favor complete todos los campos';
    } else {
        $usuarioModel = new Usuario();
        $resultado = $usuarioModel->login($usuario, $password);
        
        if ($resultado['success']) {
            // Login exitoso - crear sesión
            $_SESSION['usuario_id'] = $resultado['data']['id'];
            $_SESSION['usuario_nombre'] = $resultado['data']['nombre'];
            $_SESSION['usuario_apellido'] = $resultado['data']['apellido'];
            $_SESSION['usuario_email'] = $resultado['data']['email'];
            $_SESSION['usuario_rol'] = $resultado['data']['rol'];
            $_SESSION['login_time'] = time();
            
            // Actualizar último login
            $usuarioModel->actualizarUltimoLogin($resultado['data']['id']);
            
            // Redirigir al dashboard
            header("Location: ?slug=dashboard");
            exit;
        } else {
            $error = $resultado['message'];
        }
    }
}

// Renderizar vista
$template = new Palta('auth/loginView', 'login');
$template->assign([
    'ERROR_MESSAGE' => $error,
    'SUCCESS_MESSAGE' => $success,
    'USUARIO_VALUE' => $_POST['usuario'] ?? ''
]);
$template->display();