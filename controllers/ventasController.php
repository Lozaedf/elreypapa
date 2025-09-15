<?php
/**
 * Controlador de Ventas
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$ventaModel = new Venta();
$clienteModel = new Cliente();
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
                            'precio_unitario' => (float)$_POST['precios'][$index],
                            'descuento' => (float)($_POST['descuentos'][$index] ?? 0)
                        ];
                    }
                }
            }
            
            $datos = [
                'cliente_id' => !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null,
                'fecha_venta' => $_POST['fecha_venta'],
                'descuento' => (float)($_POST['descuento_general'] ?? 0),
                'impuestos' => (float)($_POST['impuestos'] ?? 0),
                'metodo_pago' => $_POST['metodo_pago'] ?? 'Efectivo',
                'estado' => $_POST['estado'] ?? 'Completada',
                'observaciones' => trim($_POST['observaciones']),
                'detalles' => $detalles
            ];
            
            $resultado = $ventaModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=ventas&msg=created");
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
                            'precio_unitario' => (float)$_POST['precios'][$index],
                            'descuento' => (float)($_POST['descuentos'][$index] ?? 0)
                        ];
                    }
                }
            }
            
            $datos = [
                'cliente_id' => !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null,
                'fecha_venta' => $_POST['fecha_venta'],
                'descuento' => (float)($_POST['descuento_general'] ?? 0),
                'impuestos' => (float)($_POST['impuestos'] ?? 0),
                'metodo_pago' => $_POST['metodo_pago'],
                'estado' => $_POST['estado'],
                'observaciones' => trim($_POST['observaciones'])
            ];
            
            // Solo incluir detalles si se proporcionaron
            if (!empty($detalles)) {
                $datos['detalles'] = $detalles;
            }
            
            $resultado = $ventaModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=ventas&msg=updated");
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
            $resultado = $ventaModel->cambiarEstado($id, $estado);
            if ($resultado['success']) {
                header("Location: ?slug=ventas&msg=status_changed");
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
            $resultado = $ventaModel->eliminar($id);
            if ($resultado['success']) {
                header("Location: ?slug=ventas&msg=deleted");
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
            $venta = $ventaModel->obtenerPorId($id);
            if ($venta) {
                $datosVista = [
                    'VENTA' => $venta,
                    'ESTADOS_TRANSACCIONES' => ESTADOS_TRANSACCIONES,
                    'METODOS_PAGO' => METODOS_PAGO
                ];
                
                $template = new Palta('ventas/detalleVentaView', 'admin');
                $template->assign($datosVista);
                $template->display();
                exit;
            }
        }
        break;
        
    case 'nueva_venta_rapida':
        // Vista para crear venta rápida (POS)
        $productos = $productoModel->obtenerTodos(['p.estado' => 1, 'p.stock >' => 0]);
        $clientes = $clienteModel->obtenerTodos();
        
        $datosVista = [
            'PRODUCTOS' => $productos,
            'CLIENTES' => $clientes,
            'METODOS_PAGO' => METODOS_PAGO,
            'FECHA_ACTUAL' => date('Y-m-d')
        ];
        
        $template = new Palta('ventas/ventaRapidaView', 'admin');
        $template->assign($datosVista);
        $template->display();
        exit;
        break;
        
    case 'reporte':
        // Vista de reportes de ventas
        $fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
        $fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');
        
        $reporte = $ventaModel->obtenerReportePorPeriodo($fechaInicio, $fechaFin);
        $productosMasVendidos = $ventaModel->obtenerProductosMasVendidos(10);
        
        $datosVista = [
            'REPORTE' => $reporte,
            'PRODUCTOS_MAS_VENDIDOS' => $productosMasVendidos,
            'FECHA_FIN' => $fechaFin
        ];
        
        $template = new Palta('ventas/reporteVentasView', 'admin');
        $template->assign($datosVista);
        $template->display();
        exit;
        break;
}

// Obtener parámetros de filtrado y búsqueda
$filtro = $_GET['filter'] ?? '';
$fechaInicio = $_GET['fecha_inicio'] ?? '';
$fechaFin = $_GET['fecha_fin'] ?? '';
$clienteId = (int)($_GET['cliente'] ?? 0);

// Configurar filtros
$filtros = [];

if ($filtro === 'pendientes') {
    $filtros['v.estado'] = 'Pendiente';
} elseif ($filtro === 'completadas') {
    $filtros['v.estado'] = 'Completada';
} elseif ($filtro === 'canceladas') {
    $filtros['v.estado'] = 'Cancelada';
} elseif ($filtro === 'hoy') {
    $filtros['DATE(v.fecha_venta)'] = date('Y-m-d');
}

if ($clienteId > 0) {
    $filtros['v.cliente_id'] = $clienteId;
}

// Obtener ventas con filtros o por rango de fechas
if (!empty($fechaInicio) && !empty($fechaFin)) {
    $ventas = $ventaModel->obtenerPorFechas($fechaInicio, $fechaFin);
    // Aplicar filtros adicionales
    if (!empty($filtros)) {
        $ventas = array_filter($ventas, function($venta) use ($filtros) {
            foreach ($filtros as $campo => $valor) {
                $campoLimpio = str_replace('v.', '', $campo);
                if (strpos($campo, 'DATE(') !== false) {
                    if (date('Y-m-d', strtotime($venta['fecha_venta'])) != $valor) {
                        return false;
                    }
                } elseif ($venta[$campoLimpio] != $valor) {
                    return false;
                }
            }
            return true;
        });
    }
} else {
    $ventas = $ventaModel->obtenerTodos($filtros);
}

// Obtener datos para formularios
$clientes = $clienteModel->obtenerTodos();
$productos = $productoModel->obtenerTodos(['p.estado' => 1, 'p.stock >' => 0]);

// Obtener venta para editar si es necesario
$ventaEditar = null;
if ($accion === 'editar' && isset($_GET['id'])) {
    $ventaEditar = $ventaModel->obtenerPorId((int)$_GET['id']);
}

// Mensajes de éxito
$msgSuccess = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created':
            $msgSuccess = 'Venta creada correctamente';
            break;
        case 'updated':
            $msgSuccess = 'Venta actualizada correctamente';
            break;
        case 'deleted':
            $msgSuccess = 'Venta eliminada correctamente';
            break;
        case 'status_changed':
            $msgSuccess = 'Estado de la venta cambiado correctamente';
            break;
    }
}

// Calcular estadísticas básicas para las ventas mostradas
$totalVentas = count($ventas);
$montoTotal = array_sum(array_column($ventas, 'total'));
$ventasPendientes = count(array_filter($ventas, function($v) { return $v['estado'] === 'Pendiente'; }));
$ventasCompletadas = count(array_filter($ventas, function($v) { return $v['estado'] === 'Completada'; }));

// Preparar datos para la vista
$datosVista = [
    'VENTAS' => $ventas,
    'CLIENTES' => $clientes,
    'PRODUCTOS' => $productos,
    'VENTA_EDITAR' => $ventaEditar,
    'FILTRO_ACTUAL' => $filtro,
    'FECHA_INICIO' => $fechaInicio,
    'FECHA_FIN' => $fechaFin,
    'CLIENTE_ACTUAL' => $clienteId,
    'ACCION' => $accion,
    'MENSAJE_ERROR' => $mensaje,
    'TIPO_MENSAJE' => $tipoMensaje,
    'MENSAJE_SUCCESS' => $msgSuccess,
    'TOTAL_VENTAS' => $totalVentas,
    'MONTO_TOTAL' => $montoTotal,
    'VENTAS_PENDIENTES' => $ventasPendientes,
    'VENTAS_COMPLETADAS' => $ventasCompletadas,
    'ESTADOS_TRANSACCIONES' => ESTADOS_TRANSACCIONES,
    'METODOS_PAGO' => METODOS_PAGO,
    'FECHA_ACTUAL' => date('Y-m-d')
];

// Renderizar vista
$template = new Palta('ventas/ventasView', 'admin');
$template->assign($datosVista);
$template->display();