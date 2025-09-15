<?php
/**
 * API de Categorías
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
include_once '../models/Categoria.php';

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
    $categoriaModel = new Categoria();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'con_productos':
                    $categorias = $categoriaModel->obtenerConProductos();
                    sendResponse(true, 'Categorías con productos', $categorias);
                    break;
                    
                case 'stats':
                    $estadisticas = $categoriaModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de categorías', $estadisticas);
                    break;
                    
                case 'productos':
                    if (!$id) {
                        sendResponse(false,