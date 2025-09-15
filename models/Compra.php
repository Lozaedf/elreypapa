<?php
/**
 * Modelo Compra
 * El Rey Papas
 */

class Compra extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todas las compras con información relacionada
     */
    public function obtenerTodos($filtros = []) {
        try {
            $sql = "SELECT c.*, 
                           p.nombre as proveedor_nombre,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido,
                           COUNT(cd.id) as total_items
                    FROM compras c
                    LEFT JOIN proveedores p ON c.proveedor_id = p.id
                    LEFT JOIN usuarios u ON c.usuario_id = u.id
                    LEFT JOIN compra_detalles cd ON c.id = cd.compra_id";
            
            // Generar WHERE dinámicamente
            list($where, $params, $types) = $this->generarWhere($filtros);
            if ($where) {
                $sql .= " " . $where;
            }
            
            $sql .= " GROUP BY c.id ORDER BY c.fecha_compra DESC, c.id DESC";
            
            return $this->consultar($sql, $params, $types);
        } catch (Exception $e) {
            logMessage("Error al obtener compras: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener compra por ID con detalles
     */
    public function obtenerPorId($id) {
        try {
            // Obtener compra principal
            $sql = "SELECT c.*, 
                           p.nombre as proveedor_nombre,
                           p.contacto as proveedor_contacto,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido
                    FROM compras c
                    LEFT JOIN proveedores p ON c.proveedor_id = p.id
                    LEFT JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.id = ?";
            
            $compra = $this->consultarUno($sql, [$id], 'i');
            
            if ($compra) {
                // Obtener detalles de la compra
                $compra['detalles'] = $this->obtenerDetalles($id);
            }
            
            return $compra;
        } catch (Exception $e) {
            logMessage("Error al obtener compra ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Obtener detalles de una compra
     */
    public function obtenerDetalles($compraId) {
        try {
            $sql = "SELECT cd.*, 
                           p.codigo as producto_codigo,
                           p.nombre as producto_nombre,
                           p.stock as producto_stock_actual
                    FROM compra_detalles cd
                    LEFT JOIN productos p ON cd.producto_id = p.id
                    WHERE cd.compra_id = ?
                    ORDER BY cd.id ASC";
            
            return $this->consultar($sql, [$compraId], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener detalles de compra: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Crear nueva compra con detalles
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['proveedor_id', 'fecha_compra', 'detalles'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'Proveedor, fecha y productos son requeridos'
                ];
            }
            
            if (empty($datos['detalles']) || !is_array($datos['detalles'])) {
                return [
                    'success' => false,
                    'message' => 'Debe agregar al menos un producto'
                ];
            }
            
            $this->iniciarTransaccion();
            
            try {
                // Generar número de compra
                $numeroCompra = $this->generarNumeroCompra();
                
                // Calcular totales
                $subtotal = 0;
                foreach ($datos['detalles'] as $detalle) {
                    $subtotal += $detalle['cantidad'] * $detalle['precio_unitario'];
                }
                
                $impuestos = $datos['impuestos'] ?? 0;
                $total = $subtotal + $impuestos;
                
                // Limpiar datos
                $datos = $this->limpiarDatos($datos);
                
                // Insertar compra principal
                $sql = "INSERT INTO compras 
                        (numero_compra, proveedor_id, usuario_id, fecha_compra, 
                         subtotal, impuestos, total, estado, observaciones, fecha_registro) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $usuarioId = $_SESSION['usuario_id'] ?? $datos['usuario_id'];
                
                $resultado = $this->ejecutar($sql, [
                    $numeroCompra,
                    $datos['proveedor_id'],
                    $usuarioId,
                    $datos['fecha_compra'],
                    $subtotal,
                    $impuestos,
                    $total,
                    $datos['estado'] ?? 'Pendiente',
                    $datos['observaciones'] ?? null
                ], 'siisddss');
                
                if (!$resultado['success']) {
                    throw new Exception($resultado['error']);
                }
                
                $compraId = $resultado['insert_id'];
                
                // Insertar detalles de la compra
                foreach ($datos['detalles'] as $detalle) {
                    $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                    
                    $sqlDetalle = "INSERT INTO compra_detalles 
                                   (compra_id, producto_id, cantidad, precio_unitario, subtotal) 
                                   VALUES (?, ?, ?, ?, ?)";
                    
                    $resultadoDetalle = $this->ejecutar($sqlDetalle, [
                        $compraId,
                        $detalle['producto_id'],
                        $detalle['cantidad'],
                        $detalle['precio_unitario'],
                        $subtotalDetalle
                    ], 'iiidd');
                    
                    if (!$resultadoDetalle['success']) {
                        throw new Exception("Error al insertar detalle: " . $resultadoDetalle['error']);
                    }
                    
                    // Si la compra está completada, actualizar stock
                    if (($datos['estado'] ?? 'Pendiente') === 'Completada') {
                        $this->actualizarStockProducto($detalle['producto_id'], $detalle['cantidad'], 'Entrada', $numeroCompra, $usuarioId);
                    }
                }
                
                $this->confirmarTransaccion();
                
                logMessage("Compra creada: {$numeroCompra}", 'INFO');
                
                return [
                    'success' => true,
                    'message' => 'Compra creada correctamente',
                    'id' => $compraId,
                    'numero_compra' => $numeroCompra
                ];
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al crear compra: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear compra: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualizar compra
     */
    public function actualizar($id, $datos) {
        try {
            $this->iniciarTransaccion();
            
            try {
                // Obtener compra actual
                $compraActual = $this->obtenerPorId($id);
                if (!$compraActual) {
                    throw new Exception("Compra no encontrada");
                }
                
                // Si cambia de Pendiente a Completada, actualizar stock
                $estadoAnterior = $compraActual['estado'];
                $estadoNuevo = $datos['estado'] ?? $estadoAnterior;
                
                // Calcular totales si hay detalles
                if (isset($datos['detalles']) && is_array($datos['detalles'])) {
                    $subtotal = 0;
                    foreach ($datos['detalles'] as $detalle) {
                        $subtotal += $detalle['cantidad'] * $detalle['precio_unitario'];
                    }
                    $impuestos = $datos['impuestos'] ?? 0;
                    $total = $subtotal + $impuestos;
                } else {
                    $subtotal = $datos['subtotal'] ?? $compraActual['subtotal'];
                    $impuestos = $datos['impuestos'] ?? $compraActual['impuestos'];
                    $total = $datos['total'] ?? $compraActual['total'];
                }
                
                // Limpiar datos
                $datos = $this->limpiarDatos($datos);
                
                // Actualizar compra principal
                $sql = "UPDATE compras 
                        SET proveedor_id = ?, fecha_compra = ?, subtotal = ?, 
                            impuestos = ?, total = ?, estado = ?, observaciones = ?, 
                            fecha_modificacion = NOW() 
                        WHERE id = ?";
                
                $resultado = $this->ejecutar($sql, [
                    $datos['proveedor_id'] ?? $compraActual['proveedor_id'],
                    $datos['fecha_compra'] ?? $compraActual['fecha_compra'],
                    $subtotal,
                    $impuestos,
                    $total,
                    $estadoNuevo,
                    $datos['observaciones'] ?? $compraActual['observaciones'],
                    $id
                ], 'isdddss');
                
                if (!$resultado['success']) {
                    throw new Exception($resultado['error']);
                }
                
                // Actualizar detalles si se proporcionan
                if (isset($datos['detalles']) && is_array($datos['detalles'])) {
                    // Eliminar detalles actuales
                    $this->ejecutar("DELETE FROM compra_detalles WHERE compra_id = ?", [$id], 'i');
                    
                    // Insertar nuevos detalles
                    foreach ($datos['detalles'] as $detalle) {
                        $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                        
                        $sqlDetalle = "INSERT INTO compra_detalles 
                                       (compra_id, producto_id, cantidad, precio_unitario, subtotal) 
                                       VALUES (?, ?, ?, ?, ?)";
                        
                        $this->ejecutar($sqlDetalle, [
                            $id,
                            $detalle['producto_id'],
                            $detalle['cantidad'],
                            $detalle['precio_unitario'],
                            $subtotalDetalle
                        ], 'iiidd');
                    }
                }
                
                // Manejar cambios de stock según estado
                if ($estadoAnterior !== $estadoNuevo) {
                    $detalles = isset($datos['detalles']) ? $datos['detalles'] : $compraActual['detalles'];
                    $usuarioId = $_SESSION['usuario_id'] ?? 1;
                    
                    foreach ($detalles as $detalle) {
                        if ($estadoAnterior === 'Pendiente' && $estadoNuevo === 'Completada') {
                            // Agregar stock
                            $this->actualizarStockProducto($detalle['producto_id'], $detalle['cantidad'], 'Entrada', $compraActual['numero_compra'], $usuarioId);
                        } elseif ($estadoAnterior === 'Completada' && $estadoNuevo === 'Cancelada') {
                            // Quitar stock
                            $this->actualizarStockProducto($detalle['producto_id'], -$detalle['cantidad'], 'Salida', $compraActual['numero_compra'], $usuarioId);
                        }
                    }
                }
                
                $this->confirmarTransaccion();
                
                logMessage("Compra actualizada ID: {$id}", 'INFO');
                
                return [
                    'success' => true,
                    'message' => 'Compra actualizada correctamente'
                ];
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al actualizar compra: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar compra: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cambiar estado de la compra
     */
    public function cambiarEstado($id, $estado) {
        try {
            $compra = $this->obtenerPorId($id);
            if (!$compra) {
                return [
                    'success' => false,
                    'message' => 'Compra no encontrada'
                ];
            }
            
            return $this->actualizar($id, ['estado' => $estado]);
        } catch (Exception $e) {
            logMessage("Error al cambiar estado compra: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Eliminar compra
     */
    public function eliminar($id) {
        try {
            $compra = $this->obtenerPorId($id);
            if (!$compra) {
                return [
                    'success' => false,
                    'message' => 'Compra no encontrada'
                ];
            }
            
            // Solo se pueden eliminar compras pendientes o canceladas
            if ($compra['estado'] === 'Completada') {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar una compra completada'
                ];
            }
            
            $this->iniciarTransaccion();
            
            try {
                // Eliminar detalles
                $this->ejecutar("DELETE FROM compra_detalles WHERE compra_id = ?", [$id], 'i');
                
                // Eliminar compra
                $resultado = $this->ejecutar("DELETE FROM compras WHERE id = ?", [$id], 'i');
                
                if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                    $this->confirmarTransaccion();
                    logMessage("Compra eliminada ID: {$id}", 'INFO');
                    return [
                        'success' => true,
                        'message' => 'Compra eliminada correctamente'
                    ];
                } else {
                    throw new Exception("No se pudo eliminar la compra");
                }
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al eliminar compra: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar compra'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de compras
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total compras
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM compras");
            $stats['total'] = $result['total'];
            
            // Compras por estado
            $result = $this->consultar("SELECT estado, COUNT(*) as cantidad FROM compras GROUP BY estado");
            foreach ($result as $row) {
                $stats['por_estado'][$row['estado']] = $row['cantidad'];
            }
            
            // Total gastado
            $result = $this->consultarUno("SELECT SUM(total) as total_gastado FROM compras WHERE estado = 'Completada'");
            $stats['total_gastado'] = $result['total_gastado'] ?? 0;
            
            // Compras este mes
            $result = $this->consultarUno("
                SELECT COUNT(*) as mes_actual 
                FROM compras 
                WHERE MONTH(fecha_compra) = MONTH(CURRENT_DATE()) 
                AND YEAR(fecha_compra) = YEAR(CURRENT_DATE())
            ");
            $stats['mes_actual'] = $result['mes_actual'];
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas compras: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Generar número de compra único
     */
    private function generarNumeroCompra() {
        $fecha = date('Ymd');
        $ultimoNumero = $this->consultarUno("
            SELECT numero_compra 
            FROM compras 
            WHERE numero_compra LIKE 'C{$fecha}%' 
            ORDER BY numero_compra DESC 
            LIMIT 1
        ");
        
        if ($ultimoNumero) {
            $secuencial = intval(substr($ultimoNumero['numero_compra'], -4)) + 1;
        } else {
            $secuencial = 1;
        }
        
        return 'C' . $fecha . str_pad($secuencial, 4, '0', STR_PAD_LEFT);
    }
    
    /**
     * Actualizar stock de producto
     */
    private function actualizarStockProducto($productoId, $cantidad, $tipoMovimiento, $referencia, $usuarioId) {
        try {
            // Obtener stock actual
            $producto = $this->consultarUno("SELECT stock FROM productos WHERE id = ?", [$productoId], 'i');
            if (!$producto) {
                throw new Exception("Producto no encontrado");
            }
            
            $stockAnterior = $producto['stock'];
            $nuevoStock = $stockAnterior + ($tipoMovimiento === 'Entrada' ? $cantidad : -$cantidad);
            
            if ($nuevoStock < 0) {
                throw new Exception("Stock insuficiente para el producto");
            }
            
            // Actualizar stock del producto
            $this->ejecutar("UPDATE productos SET stock = ? WHERE id = ?", [$nuevoStock, $productoId], 'ii');
            
            // Registrar movimiento de inventario
            $this->ejecutar("
                INSERT INTO inventario_movimientos 
                (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, referencia, motivo, fecha) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Compra', NOW())
            ", [
                $productoId, $usuarioId, $tipoMovimiento, abs($cantidad), 
                $stockAnterior, $nuevoStock, $referencia
            ], 'iisiiis');
            
        } catch (Exception $e) {
            throw new Exception("Error al actualizar stock: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener compras por rango de fechas
     */
    public function obtenerPorFechas($fechaInicio, $fechaFin) {
        try {
            $sql = "SELECT c.*, 
                           p.nombre as proveedor_nombre,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido
                    FROM compras c
                    LEFT JOIN proveedores p ON c.proveedor_id = p.id
                    LEFT JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.fecha_compra BETWEEN ? AND ?
                    ORDER BY c.fecha_compra DESC";
            
            return $this->consultar($sql, [$fechaInicio, $fechaFin], 'ss');
        } catch (Exception $e) {
            logMessage("Error al obtener compras por fechas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener compras por proveedor
     */
    public function obtenerPorProveedor($proveedorId) {
        try {
            $sql = "SELECT c.*, 
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido,
                           COUNT(cd.id) as total_items
                    FROM compras c
                    LEFT JOIN usuarios u ON c.usuario_id = u.id
                    LEFT JOIN compra_detalles cd ON c.id = cd.compra_id
                    WHERE c.proveedor_id = ?
                    GROUP BY c.id
                    ORDER BY c.fecha_compra DESC";
            
            return $this->consultar($sql, [$proveedorId], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener compras por proveedor: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
}