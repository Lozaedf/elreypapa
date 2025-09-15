<?php
/**
 * Modelo Producto
 * El Rey Papas
 */

class Producto extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todos los productos con información de categoría y proveedor
     */
    public function obtenerTodos($filtros = []) {
        try {
            $sql = "SELECT p.*, 
                           c.nombre as categoria_nombre,
                           pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id";
            
            // Generar WHERE dinámicamente
            list($where, $params, $types) = $this->generarWhere($filtros);
            $sql .= " " . $where;
            
            $sql .= " ORDER BY p.nombre ASC";
            
            return $this->consultar($sql, $params, $types);
        } catch (Exception $e) {
            logMessage("Error al obtener productos: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener producto por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT p.*, 
                           c.nombre as categoria_nombre,
                           pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                    WHERE p.id = ?";
            
            return $this->consultarUno($sql, [$id], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener producto ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Obtener productos con bajo stock
     */
    public function obtenerBajoStock($limite = null) {
        try {
            $sql = "SELECT p.*, 
                           c.nombre as categoria_nombre,
                           pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                    WHERE p.stock <= p.stock_minimo AND p.estado = 1
                    ORDER BY p.stock ASC";
            
            if ($limite) {
                $sql .= " LIMIT " . (int)$limite;
            }
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener productos bajo stock: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener productos sin stock
     */
    public function obtenerSinStock() {
        try {
            $sql = "SELECT p.*, 
                           c.nombre as categoria_nombre,
                           pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                    WHERE p.stock = 0 AND p.estado = 1
                    ORDER BY p.nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener productos sin stock: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Crear nuevo producto
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['codigo', 'nombre', 'precio_costo', 'precio_venta', 'stock'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'Campos requeridos: ' . implode(', ', $faltantes)
                ];
            }
            
            // Verificar que el código no exista
            if ($this->existeCodigo($datos['codigo'])) {
                return [
                    'success' => false,
                    'message' => 'El código del producto ya existe'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "INSERT INTO productos 
                    (codigo, nombre, descripcion, precio_costo, precio_venta, stock, 
                     stock_minimo, categoria_id, proveedor_id, imagen, estado, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $resultado = $this->ejecutar($sql, [
                $datos['codigo'],
                $datos['nombre'],
                $datos['descripcion'] ?? null,
                $datos['precio_costo'],
                $datos['precio_venta'],
                $datos['stock'],
                $datos['stock_minimo'] ?? 5,
                !empty($datos['categoria_id']) ? $datos['categoria_id'] : null,
                !empty($datos['proveedor_id']) ? $datos['proveedor_id'] : null,
                $datos['imagen'] ?? null,
                $datos['estado'] ?? 1
            ], 'sssddiiissi');
            
            if ($resultado['success']) {
                logMessage("Producto creado: " . $datos['codigo'], 'INFO');
                return [
                    'success' => true,
                    'message' => 'Producto creado correctamente',
                    'id' => $resultado['insert_id']
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al crear producto: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear producto'
            ];
        }
    }
    
    /**
     * Actualizar producto
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que el código no exista para otro producto
            if (isset($datos['codigo']) && $this->existeCodigo($datos['codigo'], $id)) {
                return [
                    'success' => false,
                    'message' => 'El código del producto ya existe'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "UPDATE productos 
                    SET codigo = ?, nombre = ?, descripcion = ?, precio_costo = ?, 
                        precio_venta = ?, stock = ?, stock_minimo = ?, categoria_id = ?, 
                        proveedor_id = ?, imagen = ?, estado = ?, fecha_modificacion = NOW() 
                    WHERE id = ?";
            
            $resultado = $this->ejecutar($sql, [
                $datos['codigo'],
                $datos['nombre'],
                $datos['descripcion'] ?? null,
                $datos['precio_costo'],
                $datos['precio_venta'],
                $datos['stock'],
                $datos['stock_minimo'] ?? 5,
                !empty($datos['categoria_id']) ? $datos['categoria_id'] : null,
                !empty($datos['proveedor_id']) ? $datos['proveedor_id'] : null,
                $datos['imagen'] ?? null,
                $datos['estado'] ?? 1,
                $id
            ], 'sssddiiissii');
            
            if ($resultado['success']) {
                logMessage("Producto actualizado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Producto actualizado correctamente'
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al actualizar producto: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar producto'
            ];
        }
    }
    
    /**
     * Cambiar estado del producto
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE productos SET estado = ?, fecha_modificacion = NOW() WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$estado, $id], 'ii');
            
            if ($resultado['success']) {
                $accion = $estado ? 'activado' : 'desactivado';
                logMessage("Producto {$accion} ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => "Producto {$accion} correctamente"
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al cambiar estado producto: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Actualizar stock del producto
     */
    public function actualizarStock($id, $nuevoStock, $motivo = 'Ajuste manual') {
        try {
            $this->iniciarTransaccion();
            
            // Obtener stock anterior
            $producto = $this->obtenerPorId($id);
            if (!$producto) {
                throw new Exception("Producto no encontrado");
            }
            
            $stockAnterior = $producto['stock'];
            
            // Actualizar stock
            $sql = "UPDATE productos SET stock = ?, fecha_modificacion = NOW() WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$nuevoStock, $id], 'ii');
            
            if (!$resultado['success']) {
                throw new Exception($resultado['error']);
            }
            
            // Registrar movimiento de inventario
            $cantidad = $nuevoStock - $stockAnterior;
            $tipoMovimiento = $cantidad > 0 ? 'Entrada' : 'Salida';
            $cantidad = abs($cantidad);
            
            $sqlMov = "INSERT INTO inventario_movimientos 
                       (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior, 
                        stock_nuevo, referencia, motivo, fecha) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Ajuste manual', ?, NOW())";
            
            $usuarioId = $_SESSION['usuario_id'] ?? 1;
            $resultadoMov = $this->ejecutar($sqlMov, [
                $id, $usuarioId, $tipoMovimiento, $cantidad, 
                $stockAnterior, $nuevoStock, $motivo
            ], 'iisiiis');
            
            if (!$resultadoMov['success']) {
                throw new Exception("Error al registrar movimiento: " . $resultadoMov['error']);
            }
            
            $this->confirmarTransaccion();
            
            logMessage("Stock actualizado - Producto ID: {$id}, Stock anterior: {$stockAnterior}, Stock nuevo: {$nuevoStock}", 'INFO');
            
            return [
                'success' => true,
                'message' => 'Stock actualizado correctamente'
            ];
            
        } catch (Exception $e) {
            $this->revertirTransaccion();
            logMessage("Error al actualizar stock: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar stock: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Eliminar producto
     */
    public function eliminar($id) {
        try {
            // Verificar dependencias
            $dependencias = $this->verificarDependencias($id);
            if (!empty($dependencias)) {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar: ' . implode(', ', $dependencias)
                ];
            }
            
            $sql = "DELETE FROM productos WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$id], 'i');
            
            if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                logMessage("Producto eliminado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Producto eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Producto no encontrado'
                ];
            }
        } catch (Exception $e) {
            logMessage("Error al eliminar producto: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar producto'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de productos
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total productos
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM productos");
            $stats['total'] = $result['total'];
            
            // Productos activos
            $result = $this->consultarUno("SELECT COUNT(*) as activos FROM productos WHERE estado = 1");
            $stats['activos'] = $result['activos'];
            
            // Productos con bajo stock
            $result = $this->consultarUno("SELECT COUNT(*) as bajo_stock FROM productos WHERE stock <= stock_minimo AND estado = 1");
            $stats['bajo_stock'] = $result['bajo_stock'];
            
            // Productos sin stock
            $result = $this->consultarUno("SELECT COUNT(*) as sin_stock FROM productos WHERE stock = 0 AND estado = 1");
            $stats['sin_stock'] = $result['sin_stock'];
            
            // Valor total del inventario
            $result = $this->consultarUno("SELECT SUM(stock * precio_costo) as valor_inventario FROM productos WHERE estado = 1");
            $stats['valor_inventario'] = $result['valor_inventario'] ?? 0;
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas productos: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Buscar productos por término
     */
    public function buscar($termino, $limite = 50) {
        try {
            $termino = "%{$termino}%";
            
            $sql = "SELECT p.*, 
                           c.nombre as categoria_nombre,
                           pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                    WHERE (p.codigo LIKE ? OR p.nombre LIKE ? OR p.descripcion LIKE ?) 
                          AND p.estado = 1
                    ORDER BY p.nombre ASC
                    LIMIT ?";
            
            return $this->consultar($sql, [$termino, $termino, $termino, $limite], 'sssi');
        } catch (Exception $e) {
            logMessage("Error en búsqueda de productos: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Verificar si existe código
     */
    private function existeCodigo($codigo, $excluirId = null) {
        try {
            $sql = "SELECT id FROM productos WHERE codigo = ?";
            $params = [$codigo];
            $types = 's';
            
            if ($excluirId) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
                $types .= 'i';
            }
            
            $resultado = $this->consultarUno($sql, $params, $types);
            return $resultado !== null;
        } catch (Exception $e) {
            logMessage("Error al verificar código existente: " . $e->getMessage(), 'ERROR');
            return true; // Por seguridad, asumir que existe
        }
    }
    
    /**
     * Verificar dependencias antes de eliminar
     */
    private function verificarDependencias($id) {
        $dependencias = [];
        
        try {
            // Verificar en compra_detalles
            $result = $this->consultarUno("SELECT COUNT(*) as count FROM compra_detalles WHERE producto_id = ?", [$id], 'i');
            if ($result['count'] > 0) {
                $dependencias[] = 'está referenciado en compras';
            }
            
            // Verificar en venta_detalles
            $result = $this->consultarUno("SELECT COUNT(*) as count FROM venta_detalles WHERE producto_id = ?", [$id], 'i');
            if ($result['count'] > 0) {
                $dependencias[] = 'está referenciado en ventas';
            }
            
            // Verificar en inventario_movimientos
            $result = $this->consultarUno("SELECT COUNT(*) as count FROM inventario_movimientos WHERE producto_id = ?", [$id], 'i');
            if ($result['count'] > 0) {
                $dependencias[] = 'tiene movimientos de inventario';
            }
            
        } catch (Exception $e) {
            logMessage("Error al verificar dependencias: " . $e->getMessage(), 'ERROR');
        }
        
        return $dependencias;
    }
}