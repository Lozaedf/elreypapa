<?php
/**
 * API de Clientes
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
include_once '../models/Cliente.php';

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
    $clienteModel = new Cliente();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'con_ventas':
                    $clientes = $clienteModel->obtenerConVentas();
                    sendResponse(true, 'Clientes con estadísticas de ventas', $clientes);
                    break;
                    
                case 'stats':
                    $estadisticas = $clienteModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de clientes', $estadisticas);
                    break;
                    
                case 'search':
                    $termino = $_GET['q'] ?? '';
                    if (empty($termino)) {
                        sendResponse(false, 'Término de búsqueda requerido');
                    }
                    
                    $clientes = $clienteModel->buscar($termino);
                    sendResponse(true, 'Clientes encontrados', $clientes);
                    break;
                    
                default:
                    if ($id) {
                        $cliente = $clienteModel->obtenerPorId($id);
                        if ($cliente) {
                            sendResponse(true, 'Cliente encontrado', $cliente);
                        } else {
                            sendResponse(false, 'Cliente no encontrado');
                        }
                    } else {
                        $activos = !isset($_GET['todos']);
                        $clientes = $clienteModel->obtenerTodos($activos);
                        sendResponse(true, 'Lista de clientes', $clientes);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['nombre']) || empty($input['apellido'])) {
                sendResponse(false, 'Nombre y apellido son requeridos');
            }
            
            $resultado = $clienteModel->crear($input);
            sendResponse($resultado['success'], $resultado['message'], $resultado);
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de cliente requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $resultado = $clienteModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de cliente requerido');
            }
            
            $resultado = $clienteModel->eliminar($id);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Clientes: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}