<?php
/**
 * Controlador de Proveedores
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$proveedorModel = new Proveedor();

$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
$accion = $_GET['action'] ?? '';

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'nombre' => trim($_POST['nombre']),
                'contacto' => trim($_POST['contacto']),
                'telefono' => trim($_POST['telefono']),
                'email' => trim($_POST['email']),
                'direccion' => trim($_POST['direccion']),
                'cuit' => trim($_POST['cuit']),
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $proveedorModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=proveedores&msg=created");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'editar':
        $id = (int)($_GET['id'] ?? 0);
        if ($_