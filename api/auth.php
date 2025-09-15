<?php
/**
 * API de Autenticación
 * El Rey Papas
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();
include_once '../env.php';
include_once '../models/DBAbstract.php';
include_once '../models/Usuario.php';

// Función para enviar respuesta JSON
function sendResponse($success, $message = '', $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Obtener método y acción
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'POST':
            switch ($action) {
                case 'login':
                    $input = json_decode(file_get_contents('php://input'), true);
                    
                    if (empty($input['usuario']) || empty($input['password'])) {
                        sendResponse(false, 'Usuario y contraseña son requeridos');
                    }
                    
                    $usuarioModel = new Usuario();
                    $resultado = $usuarioModel->login($input['usuario'], $input['password']);
                    
                    if ($resultado['success']) {
                        $_SESSION['usuario_id'] = $resultado['data']['id'];
                        $_SESSION['usuario_nombre'] = $resultado['data']['nombre'];
                        $_SESSION['usuario_apellido'] = $resultado['data']['apellido'];
                        $_SESSION['usuario_email'] = $resultado['data']['email'];
                        $_SESSION['usuario_rol'] = $resultado['data']['rol'];
                        $_SESSION['login_time'] = time();
                        
                        $usuarioModel->actualizarUltimoLogin($resultado['data']['id']);
                        
                        sendResponse(true, 'Login exitoso', [
                            'usuario' => $resultado['data'],
                            'redirect' => '?slug=dashboard'
                        ]);
                    } else {
                        sendResponse(false, $resultado['message']);
                    }
                    break;
                    
                case 'logout':
                    session_destroy();
                    sendResponse(true, 'Sesión cerrada correctamente');
                    break;
                    
                default:
                    sendResponse(false, 'Acción no válida');
                    break;
            }
            break;
            
        case 'GET':
            switch ($action) {
                case 'check_session':
                    if (isset($_SESSION['usuario_id'])) {
                        $usuarioModel = new Usuario();
                        $usuario = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);
                        
                        if ($usuario && $usuario['estado'] == 1) {
                            sendResponse(true, 'Sesión activa', [
                                'usuario' => $usuario,
                                'session_time' => $_SESSION['login_time'] ?? 0
                            ]);
                        } else {
                            session_destroy();
                            sendResponse(false, 'Sesión inválida');
                        }
                    } else {
                        sendResponse(false, 'No hay sesión activa');
                    }
                    break;
                    
                case 'user_info':
                    if (!isset($_SESSION['usuario_id'])) {
                        sendResponse(false, 'No autorizado');
                    }
                    
                    $usuarioModel = new Usuario();
                    $usuario = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);
                    
                    if ($usuario) {
                        unset($usuario['password']);
                        sendResponse(true, 'Información de usuario', $usuario);
                    } else {
                        sendResponse(false, 'Usuario no encontrado');
                    }
                    break;
                    
                default:
                    sendResponse(false, 'Acción no válida');
                    break;
            }
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Auth: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}