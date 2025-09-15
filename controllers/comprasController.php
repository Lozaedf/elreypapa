<?php
/**
 * Controlador de Compras
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$compraModel = new Compra();
$proveedorModel = new Proveedor();
$productoModel = new Producto();

$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
$accion = $_GET['action'] ?? '';

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Procesar detalles de productos
            $detalles = [];
            if (isset($_POST['productos']) && is_array($_POST['productos'])) {
                foreach ($_POST['productos'] as $index => $productoId) {
                    if (!empty($productoId) && !empty($_POST['cantidades'][$index]) && !empty($_POST['precios'][$index])) {
                        $detalles[] = [
                            'producto_id' => (int)$productoId,
                            'cantidad' => (int)$_POST['cantidades'][$index],
                            'precio_unitario' => (float)$_POST['precios'][$index]
                        ];
                    }
                }
            }
            
            $datos = [
                'proveedor_id' => (int)$_POST['proveedor_id'],
                'fecha_compra' => $_POST['fecha_compra'],
                'impuestos' => (float)($_POST['impuestos'] ?? 0),
                'estado' => $_POST['estado'] ?? 'Pendiente',
                'observaciones' => trim($_POST['observaciones']),
                'detalles' => $detalles
            ];
            
            $resultado = $compraModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=compras&msg=created");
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
            // Procesar detalles de productos
            $detalles = [];
            if (isset($_POST['productos']) && is_array($_POST['productos'])) {
                foreach ($_POST['productos'] as $index => $productoId) {
                    if (!empty($productoId) && !empty($_POST['cantidades'][$index]) && !empty($_POST['precios'][$index])) {
                        $detalles[] = [
                            'producto_id' => (int)$productoId,
                            'cantidad' => (int)$_POST['cantidades'][$index],
                            'precio_unitario' => (float)$_POST['precios'][$index]
                        ];
                    }
                }
            }
            
            $datos = [
                'proveedor_id' => (int)$_POST['proveedor_id'],
                'fecha_compra' => $_POST['fecha_compra'],
                'impuestos' => (float)($_POST['impuestos'] ?? 0),
                'estado' => $_POST['estado'],
                'observaciones' => trim($_POST['observaciones'])
            ];
            
            // Solo incluir detalles si se proporcionaron
            if (!empty($detalles)) {
                $datos['detalles'] = $detalles;
            }
            
            $resultado = $compraModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=compras&msg=updated");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'cambiar_estado':
        $id = (int)($_GET['id'] ?? 0);
        $estado = $_GET['estado'] ?? '';
        
        if ($id > 0 && !empty($estado)) {
            $resultado = $compraModel->cambiarEstado($id, $estado);
            if ($resultado['success']) {
                header("Location: ?slug=compras&msg=status_changed");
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
            $resultado = $compraModel->eliminar($id);
            if ($resultado['success']) {
                header("Location: ?slug=compras&msg=deleted");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'ver_detalle':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            $compra = $compraModel->obtenerPorId($id);
            if ($compra) {
                $datosVista = [
                    'COMPRA' => $compra,
                    'ESTADOS_TRANSACCIONES' => ESTADOS_TRANSACCIONES
                ];
                
                $template = new Palta('compras/detalleCompraView', 'admin');
                $template->assign($datosVista);
                $template->display();
                exit;
            }
        }
        break;
}

// Obtener parámetros de filtrado y búsqueda
$filtro = $_GET['filter'] ?? '';
$fechaInicio = $_GET['fecha_inicio'] ?? '';
$fechaFin = $_GET['fecha_fin'] ?? '';
$proveedorId = (int)($_GET['proveedor'] ?? 0);

// Configurar filtros
$filtros = [];

if ($filtro === 'pendientes') {
    $filtros['c.estado'] = 'Pendiente';
} elseif ($filtro === 'completadas') {
    $filtros['c.estado'] = 'Completada';
} elseif ($filtro === 'canceladas') {
    $filtros['c.estado'] = 'Cancelada';
}

if ($proveedorId > 0) {
    $filtros['c.proveedor_id'] = $proveedorId;
}

// Obtener compras con filtros o por rango de fechas
if (!empty($fechaInicio) && !empty($fechaFin)) {
    $compras = $compraModel->obtenerPorFechas($fechaInicio, $fechaFin);
    // Aplicar filtros adicionales
    if (!empty($filtros)) {
        $compras = array_filter($compras, function($compra) use ($filtros) {
            foreach ($filtros as $campo => $valor) {
                $campoLimpio = str_replace('c.', '', $campo);
                if ($compra[$campoLimpio] != $valor) {
                    return false;
                }
            }
            return true;
        });
    }
} else {
    $compras = $compraModel->obtenerTodos($filtros);
}

// Obtener datos para formularios
$proveedores = $proveedorModel->obtenerTodos();
$productos = $productoModel->obtenerTodos(['p.estado' => 1]);

// Obtener compra para editar si es necesario
$compraEditar = null;
if ($accion === 'editar' && isset($_GET['id'])) {
    $compraEditar = $compraModel->obtenerPorId((int)$_GET['id']);
}

// Mensajes de éxito
$msgSuccess = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created':
            $msgSuccess = 'Compra creada correctamente';
            break;
        case 'updated':
            $msgSuccess = 'Compra actualizada correctamente';
            break;
        case 'deleted':
            $msgSuccess = 'Compra eliminada correctamente';
            break;
        case 'status_changed':
            $msgSuccess = 'Estado de la compra cambiado correctamente';
            break;
    }
}

// Calcular estadísticas básicas para las compras mostradas
$totalCompras = count($compras);
$montoTotal = array_sum(array_column($compras, 'total'));
$comprasPendientes = count(array_filter($compras, function($c) { return $c['estado'] === 'Pendiente'; }));
$comprasCompletadas = count(array_filter($compras, function($c) { return $c['estado'] === 'Completada'; }));

// Preparar datos para la vista
$datosVista = [
    'COMPRAS' => $compras,
    'PROVEEDORES' => $proveedores,
    'PRODUCTOS' => $productos,
    'COMPRA_EDITAR' => $compraEditar,
    'FILTRO_ACTUAL' => $filtro,
    'FECHA_INICIO' => $fechaInicio,
    'FECHA_FIN' => $fechaFin,
    'PROVEEDOR_ACTUAL' => $proveedorId,
    'ACCION' => $accion,
    'MENSAJE_ERROR' => $mensaje,
    'TIPO_MENSAJE' => $tipoMensaje,
    'MENSAJE_SUCCESS' => $msgSuccess,
    'TOTAL_COMPRAS' => $totalCompras,
    'MONTO_TOTAL' => $montoTotal,
    'COMPRAS_PENDIENTES' => $comprasPendientes,
    'COMPRAS_COMPLETADAS' => $comprasCompletadas,
    'ESTADOS_TRANSACCIONES' => ESTADOS_TRANSACCIONES,
    'FECHA_ACTUAL' => date('Y-m-d')
];

// Renderizar vista
$template = new Palta('compras/comprasView', 'admin');
$template->assign($datosVista);
$template->display();