<?php
/**
 * API de Usuarios
 * El Rey Papas
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Verificar autenticación
if (!isset($_SESSION['usuario_id'])) {
    sendResponse(false, 'No autorizado');
}

// Verificar permisos de administrador para operaciones CRUD
$usuarioActual = new Usuario();
$datosUsuario = $usuarioActual->obtenerPorId($_SESSION['usuario_id']);
if (!$datosUsuario || $datosUsuario['rol'] > 2) { // Solo admin y gerente
    sendResponse(false, 'No tienes permisos para esta operación');
}

// Obtener método y parámetros
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? '';

try {
    $usuarioModel = new Usuario();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'stats':
                    $estadisticas = $usuarioModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de usuarios', $estadisticas);
                    break;
                    
                case 'perfil':
                    $usuario = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);
                    if ($usuario) {
                        unset($usuario['password']);
                        sendResponse(true, 'Perfil de usuario', $usuario);
                    } else {
                        sendResponse(false, 'Usuario no encontrado');
                    }
                    break;
                    
                default:
                    if ($id) {
                        $usuario = $usuarioModel->obtenerPorId($id);
                        if ($usuario) {
                            unset($usuario['password']);
                            sendResponse(true, 'Usuario encontrado', $usuario);
                        } else {
                            sendResponse(false, 'Usuario no encontrado');
                        }
                    } else {
                        $activos = !isset($_GET['todos']);
                        $usuarios = $usuarioModel->obtenerTodos($activos);
                        
                        // Remover passwords de la respuesta
                        foreach ($usuarios as &$usuario) {
                            unset($usuario['password']);
                        }
                        
                        sendResponse(true, 'Lista de usuarios', $usuarios);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'cambiar_password':
                    if (!$id) {
                        sendResponse(false, 'ID de usuario requerido');
                    }
                    
                    $nuevaPassword = $input['password'] ?? '';
                    if (empty($nuevaPassword)) {
                        sendResponse(false, 'Nueva contraseña requerida');
                    }
                    
                    $datos = ['password' => $nuevaPassword];
                    $resultado = $usuarioModel->actualizar($id, $datos);
                    sendResponse($resultado['success'], $resultado['message']);
                    break;
                    
                case 'cambiar_mi_password':
                    $passwordActual = $input['password_actual'] ?? '';
                    $nuevaPassword = $input['nueva_password'] ?? '';
                    
                    if (empty($passwordActual) || empty($nuevaPassword)) {
                        sendResponse(false, 'Contraseña actual y nueva son requeridas');
                    }
                    
                    // Verificar contraseña actual
                    $usuario = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);
                    if (!password_verify($passwordActual, $usuario['password'])) {
                        sendResponse(false, 'Contraseña actual incorrecta');
                    }
                    
                    $datos = ['password' => $nuevaPassword];
                    $resultado = $usuarioModel->actualizar($_SESSION['usuario_id'], $datos);
                    sendResponse($resultado['success'], $resultado['message']);
                    break;
                    
                default:
                    if (empty($input['nombre']) || empty($input['apellido']) || 
                        empty($input['usuario']) || empty($input['email']) || 
                        empty($input['password'])) {
                        sendResponse(false, 'Todos los campos son requeridos');
                    }
                    
                    $resultado = $usuarioModel->crear($input);
                    sendResponse($resultado['success'], $resultado['message'], $resultado);
                    break;
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de usuario requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // No permitir cambio de password por PUT
            if (isset($input['password'])) {
                unset($input['password']);
            }
            
            $resultado = $usuarioModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de usuario requerido');
            }
            
            // No permitir eliminar al usuario actual
            if ($id == $_SESSION['usuario_id']) {
                sendResponse(false, 'No puedes eliminar tu propio usuario');
            }
            
            // Solo cambiar estado en lugar de eliminar
            $resultado = $usuarioModel->cambiarEstado($id, 0);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Usuarios: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}