<?php
/**
 * Controlador de Clientes
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$clienteModel = new Cliente();

$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
$accion = $_GET['action'] ?? '';

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'nombre' => trim($_POST['nombre']),
                'apellido' => trim($_POST['apellido']),
                'documento' => trim($_POST['documento']),
                'telefono' => trim($_POST['telefono']),
                'email' => trim($_POST['email']),
                'direccion' => trim($_POST['direccion']),
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $clienteModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=clientes&msg=created");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'editar':
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
            $datos = [
                'nombre' => trim($_POST['nombre']),
                'apellido' => trim($_POST['apellido']),
                'documento' => trim($_POST['documento']),
                'telefono' => trim($_POST['telefono']),
                'email' => trim($_POST['email']),
                'direccion' => trim($_POST['direccion']),
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $clienteModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=clientes&msg=updated");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'cambiar_estado':
        $id = (int)($_GET['id'] ?? 0);
        $estado = (int)($_GET['estado'] ?? 0);
        
        if ($id > 0) {
            $resultado = $clienteModel->cambiarEstado($id, $estado);
            if ($resultado['success']) {
                header("Location: ?slug=clientes&msg=status_changed");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'eliminar':
        $id = (int)($_GET['id'] ?? 0);
        
        if ($id > 0) {
            $resultado = $clienteModel->eliminar($id);
            if ($resultado['success']) {
                header("Location: ?slug=clientes&msg=deleted");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'ver_historial':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            // Obtener historial de ventas del cliente
            $ventaModel = new Venta();
            $historial = $ventaModel->obtenerPorCliente($id);
            
            $datosVista = [
                'CLIENTE' => $clienteModel->obtenerPorId($id),
                'HISTORIAL_VENTAS' => $historial
            ];
            
            $template = new Palta('clientes/historialClienteView', 'admin');
            $template->assign($datosVista);
            $template->display();
            exit;
        }
        break;
}

// Obtener parámetros de filtrado y búsqueda
$filtro = $_GET['filter'] ?? '';
$buscar = trim($_GET['search'] ?? '');

// Configurar filtros y obtener clientes
if (!empty($buscar)) {
    $clientes = $clienteModel->buscar($buscar);
} else {
    $clientes = $clienteModel->obtenerConVentas();
    
    // Filtrar por estado si es necesario
    if ($filtro === 'activos') {
        $clientes = array_filter($clientes, function($cli) {
            return $cli['estado'] == 1;
        });
    } elseif ($filtro === 'inactivos') {
        $clientes = array_filter($clientes, function($cli) {
            return $cli['estado'] == 0;
        });
    } elseif ($filtro === 'con_ventas') {
        $clientes = array_filter($clientes, function($cli) {
            return $cli['total_ventas'] > 0;
        });
    } elseif ($filtro === 'frecuentes') {
        // Clientes con más de 3 compras
        $clientes = array_filter($clientes, function($cli) {
            return $cli['total_ventas'] >= 3;
        });
    }
}

// Obtener cliente para editar si es necesario
$clienteEditar = null;
if ($accion === 'editar' && isset($_GET['id'])) {
    $clienteEditar = $clienteModel->obtenerPorId((int)$_GET['id']);
}

// Mensajes de éxito
$msgSuccess = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created':
            $msgSuccess = 'Cliente creado correctamente';
            break;
        case 'updated':
            $msgSuccess = 'Cliente actualizado correctamente';
            break;
        case 'deleted':
            $msgSuccess = 'Cliente eliminado correctamente';
            break;
        case 'status_changed':
            $msgSuccess = 'Estado del cliente cambiado correctamente';
            break;
    }
}

// Preparar datos para la vista
$datosVista = [
    'CLIENTES' => array_values($clientes),
    'CLIENTE_EDITAR' => $clienteEditar,
    'FILTRO_ACTUAL' => $filtro,
    'BUSCAR_ACTUAL' => $buscar,
    'ACCION' => $accion,
    'MENSAJE_ERROR' => $mensaje,
    'TIPO_MENSAJE' => $tipoMensaje,
    'MENSAJE_SUCCESS' => $msgSuccess,
    'TOTAL_CLIENTES' => count($clientes),
    'ESTADOS' => ESTADOS
];

// Renderizar vista
$template = new Palta('clientes/clientesView', 'admin');
$template->assign($datosVista);
$template->display();