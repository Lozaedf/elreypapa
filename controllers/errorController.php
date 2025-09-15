<?php
/**
 * Controlador de Errores
 * El Rey Papas
 */

// Obtener información del error
$errorCode = $_GET['code'] ?? '404';
$errorMessage = '';
$errorDescription = '';

switch ($errorCode) {
    case '403':
        $errorMessage = 'Acceso Denegado';
        $errorDescription = 'No tienes permisos para acceder a esta página.';
        break;
    case '404':
        $errorMessage = 'Página No Encontrada';
        $errorDescription = 'La página que buscas no existe o ha sido movida.';
        break;
    case '500':
        $errorMessage = 'Error Interno del Servidor';
        $errorDescription = 'Ha ocurrido un error interno. Por favor, intenta más tarde.';
        break;
    default:
        $errorMessage = 'Error Desconocido';
        $errorDescription = 'Ha ocurrido un error inesperado.';
        break;
}

// Log del error
logMessage("Error {$errorCode} - {$errorMessage} - URL: " . ($_SERVER['REQUEST_URI'] ?? ''), 'ERROR');

// Preparar datos para la vista
$datosVista = [
    'ERROR_CODE' => $errorCode,
    'ERROR_MESSAGE' => $errorMessage,
    'ERROR_DESCRIPTION' => $errorDescription,
    'BACK_URL' => $_SERVER['HTTP_REFERER'] ?? '?slug=dashboard'
];

// Renderizar vista de error
$template = new Palta('error/errorView', 'admin');
$template->assign($datosVista);
$template->display();