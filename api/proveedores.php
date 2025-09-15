<?php
/**
 * API de Proveedores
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
include_once '../models/Proveedor.php';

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

// Obtener método y parámetros
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? '';

try {
    $proveedorModel = new Proveedor();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'con_estadisticas':
                    $proveedores = $proveedorModel->obtenerConEstadisticas();
                    sendResponse(true, 'Proveedores con estadísticas', $proveedores);
                    break;
                    
                case 'stats':
                    $estadisticas = $proveedorModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de proveedores', $estadisticas);
                    break;
                    
                case 'search':
                    $termino = $_GET['q'] ?? '';
                    if (empty($termino)) {
                        sendResponse(false, 'Término de búsqueda requerido');
                    }
                    
                    $proveedores = $proveedorModel->buscar($termino);
                    sendResponse(true, 'Proveedores encontrados', $proveedores);
                    break;
                    
                default:
                    if ($id) {
                        $proveedor = $proveedorModel->obtenerPorId($id);
                        if ($proveedor) {
                            sendResponse(true, 'Proveedor encontrado', $proveedor);
                        } else {
                            sendResponse(false, 'Proveedor no encontrado');
                        }
                    } else {
                        $activos = !isset($_GET['todos']);
                        $proveedores = $proveedorModel->obtenerTodos($activos);
                        sendResponse(true, 'Lista de proveedores', $proveedores);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['nombre'])) {
                sendResponse(false, 'Nombre del proveedor es requerido');
            }
            
            $resultado = $proveedorModel->crear($input);
            sendResponse($resultado['success'], $resultado['message'], $resultado);
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de proveedor requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $resultado = $proveedorModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de proveedor requerido');
            }
            
            $resultado = $proveedorModel->eliminar($id);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Proveedores: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}