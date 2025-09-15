<?php
/**
 * Controlador de Productos
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$productoModel = new Producto();
$categoriaModel = new Categoria();
$proveedorModel = new Proveedor();

$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
$accion = $_GET['action'] ?? '';

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'codigo' => trim($_POST['codigo']),
                'nombre' => trim($_POST['nombre']),
                'descripcion' => trim($_POST['descripcion']),
                'precio_costo' => (float)$_POST['precio_costo'],
                'precio_venta' => (float)$_POST['precio_venta'],
                'stock' => (int)$_POST['stock'],
                'stock_minimo' => (int)$_POST['stock_minimo'],
                'categoria_id' => !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null,
                'proveedor_id' => !empty($_POST['proveedor_id']) ? (int)$_POST['proveedor_id'] : null,
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $productoModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=productos&msg=created");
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
                'codigo' => trim($_POST['codigo']),
                'nombre' => trim($_POST['nombre']),
                'descripcion' => trim($_POST['descripcion']),
                'precio_costo' => (float)$_POST['precio_costo'],
                'precio_venta' => (float)$_POST['precio_venta'],
                'stock' => (int)$_POST['stock'],
                'stock_minimo' => (int)$_POST['stock_minimo'],
                'categoria_id' => !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null,
                'proveedor_id' => !empty($_POST['proveedor_id']) ? (int)$_POST['proveedor_id'] : null,
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $productoModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=productos&msg=updated");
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
            $resultado = $productoModel->cambiarEstado($id, $estado);
            if ($resultado['success']) {
                header("Location: ?slug=productos&msg=status_changed");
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
            $resultado = $productoModel->eliminar($id);
            if ($resultado['success']) {
                header("Location: ?slug=productos&msg=deleted");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
        
    case 'ajustar_stock':
        $id = (int)($_GET['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
            $nuevoStock = (int)$_POST['nuevo_stock'];
            $motivo = trim($_POST['motivo']);
            
            $resultado = $productoModel->actualizarStock($id, $nuevoStock, $motivo);
            
            if ($resultado['success']) {
                header("Location: ?slug=productos&msg=stock_updated");
                exit;
            } else {
                $mensaje = $resultado['message'];
                $tipoMensaje = 'error';
            }
        }
        break;
}

// Obtener parámetros de filtrado y búsqueda
$filtro = $_GET['filter'] ?? '';
$buscar = trim($_GET['search'] ?? '');
$categoriaId = (int)($_GET['categoria'] ?? 0);
$proveedorId = (int)($_GET['proveedor'] ?? 0);

// Configurar filtros
$filtros = [];
if (!empty($buscar)) {
    // Para búsqueda libre, usar el método buscar
    $productos = $productoModel->buscar($buscar);
} else {
    // Aplicar filtros específicos
    if ($filtro === 'bajo_stock') {
        $productos = $productoModel->obtenerBajoStock();
    } elseif ($filtro === 'sin_stock') {
        $productos = $productoModel->obtenerSinStock();
    } else {
        // Filtros normales
        if ($filtro === 'activos') {
            $filtros['p.estado'] = 1;
        } elseif ($filtro === 'inactivos') {
            $filtros['p.estado'] = 0;
        }
        
        if ($categoriaId > 0) {
            $filtros['p.categoria_id'] = $categoriaId;
        }
        
        if ($proveedorId > 0) {
            $filtros['p.proveedor_id'] = $proveedorId;
        }
        
        $productos = $productoModel->obtenerTodos($filtros);
    }
}

// Obtener datos para formularios
$categorias = $categoriaModel->obtenerTodos();
$proveedores = $proveedorModel->obtenerTodos();

// Obtener producto para editar si es necesario
$productoEditar = null;
if ($accion === 'editar' && isset($_GET['id'])) {
    $productoEditar = $productoModel->obtenerPorId((int)$_GET['id']);
}

// Mensajes de éxito
$msgSuccess = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created':
            $msgSuccess = 'Producto creado correctamente';
            break;
        case 'updated':
            $msgSuccess = 'Producto actualizado correctamente';
            break;
        case 'deleted':
            $msgSuccess = 'Producto eliminado correctamente';
            break;
        case 'status_changed':
            $msgSuccess = 'Estado del producto cambiado correctamente';
            break;
        case 'stock_updated':
            $msgSuccess = 'Stock actualizado correctamente';
            break;
    }
}

// Preparar datos para la vista
$datosVista = [
    'PRODUCTOS' => $productos,
    'CATEGORIAS' => $categorias,
    'PROVEEDORES' => $proveedores,
    'PRODUCTO_EDITAR' => $productoEditar,
    'FILTRO_ACTUAL' => $filtro,
    'BUSCAR_ACTUAL' => $buscar,
    'CATEGORIA_ACTUAL' => $categoriaId,
    'PROVEEDOR_ACTUAL' => $proveedorId,
    'ACCION' => $accion,
    'MENSAJE_ERROR' => $mensaje,
    'TIPO_MENSAJE' => $tipoMensaje,
    'MENSAJE_SUCCESS' => $msgSuccess,
    'TOTAL_PRODUCTOS' => count($productos),
    'ROLES' => ROLES,
    'ESTADOS' => ESTADOS
];

// Renderizar vista
$template = new Palta('productos/productosView', 'admin');
$template->assign($datosVista);
$template->display();