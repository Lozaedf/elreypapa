<?php
/**
 * Controlador de Categorías
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos
$categoriaModel = new Categoria();

$mensaje = '';
$tipoMensaje = '';

// Procesar acciones
$accion = $_GET['action'] ?? '';

switch ($accion) {
    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = [
                'nombre' => trim($_POST['nombre']),
                'descripcion' => trim($_POST['descripcion']),
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $categoriaModel->crear($datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=categorias&msg=created");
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
                'descripcion' => trim($_POST['descripcion']),
                'estado' => (int)$_POST['estado']
            ];
            
            $resultado = $categoriaModel->actualizar($id, $datos);
            
            if ($resultado['success']) {
                header("Location: ?slug=categorias&msg=updated");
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
            $resultado = $categoriaModel->cambiarEstado($id, $estado);
            if ($resultado['success']) {
                header("Location: ?slug=categorias&msg=status_changed");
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
            $resultado = $categoriaModel->eliminar($id);
            if ($resultado['success']) {
                header("Location: ?slug=categorias&msg=deleted");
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

// Configurar filtros y obtener categorías
if (!empty($buscar)) {
    $categorias = $categoriaModel->buscar($buscar);
} else {
    $soloActivos = ($filtro !== 'todos');
    $categorias = $categoriaModel->obtenerConProductos();
    
    // Filtrar por estado si es necesario
    if ($filtro === 'activos') {
        $categorias = array_filter($categorias, function($cat) {
            return $cat['estado'] == 1;
        });
    } elseif ($filtro === 'inactivos') {
        $categorias = array_filter($categorias, function($cat) {
            return $cat['estado'] == 0;
        });
    }
}

// Obtener categoría para editar si es necesario
$categoriaEditar = null;
if ($accion === 'editar' && isset($_GET['id'])) {
    $categoriaEditar = $categoriaModel->obtenerPorId((int)$_GET['id']);
}

// Mensajes de éxito
$msgSuccess = '';
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'created':
            $msgSuccess = 'Categoría creada correctamente';
            break;
        case 'updated':
            $msgSuccess = 'Categoría actualizada correctamente';
            break;
        case 'deleted':
            $msgSuccess = 'Categoría eliminada correctamente';
            break;
        case 'status_changed':
            $msgSuccess = 'Estado de la categoría cambiado correctamente';
            break;
    }
}

// Preparar datos para la vista
$datosVista = [
    'CATEGORIAS' => array_values($categorias),
    'CATEGORIA_EDITAR' => $categoriaEditar,
    'FILTRO_ACTUAL' => $filtro,
    'BUSCAR_ACTUAL' => $buscar,
    'ACCION' => $accion,
    'MENSAJE_ERROR' => $mensaje,
    'TIPO_MENSAJE' => $tipoMensaje,
    'MENSAJE_SUCCESS' => $msgSuccess,
    'TOTAL_CATEGORIAS' => count($categorias),
    'ESTADOS' => ESTADOS
];

// Renderizar vista
$template = new Palta('categorias/categoriasView', 'admin');
$template->assign($datosVista);
$template->display();