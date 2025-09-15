<?php
/**
 * Modelo Venta
 * El Rey Papas
 */

class Venta extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todas las ventas con información relacionada
     */
    public function obtenerTodos($filtros = []) {
        try {
            $sql = "SELECT v.*, 
                           c.nombre as cliente_nombre,
                           c.apellido as cliente_apellido,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido,
                           COUNT(vd.id) as total_items
                    FROM ventas v
                    LEFT JOIN clientes c ON v.cliente_id = c.id
                    LEFT JOIN usuarios u ON v.usuario_id = u.id
                    LEFT JOIN venta_detalles vd ON v.id = vd.venta_id";
            
            // Generar WHERE dinámicamente
            list($where, $params, $types) = $this->generarWhere($filtros);
            if ($where) {
                $sql .= " " . $where;
            }
            
            $sql .= " GROUP BY v.id ORDER BY v.fecha_venta DESC, v.id DESC";
            
            return $this->consultar($sql, $params, $types);
        } catch (Exception $e) {
            logMessage("Error al obtener ventas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener venta por ID con detalles
     */
    public function obtenerPorId($id) {
        try {
            // Obtener venta principal
            $sql = "SELECT v.*, 
                           c.nombre as cliente_nombre,
                           c.apellido as cliente_apellido,
                           c.documento as cliente_documento,
                           c.telefono as cliente_telefono,
                           c.email as cliente_email,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido
                    FROM ventas v
                    LEFT JOIN clientes c ON v.cliente_id = c.id
                    LEFT JOIN usuarios u ON v.usuario_id = u.id
                    WHERE v.id = ?";
            
            $venta = $this->consultarUno($sql, [$id], 'i');
            
            if ($venta) {
                // Obtener detalles de la venta
                $venta['detalles'] = $this->obtenerDetalles($id);
            }
            
            return $venta;
        } catch (Exception $e) {
            logMessage("Error al obtener venta ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Obtener detalles de una venta
     */
    public function obtenerDetalles($ventaId) {
        try {
            $sql = "SELECT vd.*, 
                           p.codigo as producto_codigo,
                           p.nombre as producto_nombre,
                           p.stock as producto_stock_actual
                    FROM venta_detalles vd
                    LEFT JOIN productos p ON vd.producto_id = p.id
                    WHERE vd.venta_id = ?
                    ORDER BY vd.id ASC";
            
            return $this->consultar($sql, [$ventaId], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener detalles de venta: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Crear nueva venta con detalles
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['fecha_venta', 'detalles'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'Fecha y productos son requeridos'
                ];
            }
            
            if (empty($datos['detalles']) || !is_array($datos['detalles'])) {
                return [
                    'success' => false,
                    'message' => 'Debe agregar al menos un producto'
                ];
            }
            
            // Verificar stock disponible
            foreach ($datos['detalles'] as $detalle) {
                if (!$this->verificarStock($detalle['producto_id'], $detalle['cantidad'])) {
                    return [
                        'success' => false,
                        'message' => 'Stock insuficiente para uno o más productos'
                    ];
                }
            }
            
            $this->iniciarTransaccion();
            
            try {
                // Generar número de venta
                $numeroVenta = $this->generarNumeroVenta();
                
                // Calcular totales
                $subtotal = 0;
                foreach ($datos['detalles'] as $detalle) {
                    $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                    $subtotalDetalle -= $detalle['descuento'] ?? 0;
                    $subtotal += $subtotalDetalle;
                }
                
                $descuento = $datos['descuento'] ?? 0;
                $impuestos = $datos['impuestos'] ?? 0;
                $total = $subtotal - $descuento + $impuestos;
                
                // Limpiar datos
                $datos = $this->limpiarDatos($datos);
                
                // Insertar venta principal
                $sql = "INSERT INTO ventas 
                        (numero_venta, cliente_id, usuario_id, fecha_venta, 
                         subtotal, descuento, impuestos, total, metodo_pago, 
                         estado, observaciones, fecha_registro) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                
                $usuarioId = $_SESSION['usuario_id'] ?? $datos['usuario_id'];
                
                $resultado = $this->ejecutar($sql, [
                    $numeroVenta,
                    !empty($datos['cliente_id']) ? $datos['cliente_id'] : null,
                    $usuarioId,
                    $datos['fecha_venta'],
                    $subtotal,
                    $descuento,
                    $impuestos,
                    $total,
                    $datos['metodo_pago'] ?? 'Efectivo',
                    $datos['estado'] ?? 'Completada',
                    $datos['observaciones'] ?? null
                ], 'siisdddssss');
                
                if (!$resultado['success']) {
                    throw new Exception($resultado['error']);
                }
                
                $ventaId = $resultado['insert_id'];
                
                // Insertar detalles de la venta y actualizar stock
                foreach ($datos['detalles'] as $detalle) {
                    $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                    $descuentoDetalle = $detalle['descuento'] ?? 0;
                    $subtotalFinal = $subtotalDetalle - $descuentoDetalle;
                    
                    $sqlDetalle = "INSERT INTO venta_detalles 
                                   (venta_id, producto_id, cantidad, precio_unitario, descuento, subtotal) 
                                   VALUES (?, ?, ?, ?, ?, ?)";
                    
                    $resultadoDetalle = $this->ejecutar($sqlDetalle, [
                        $ventaId,
                        $detalle['producto_id'],
                        $detalle['cantidad'],
                        $detalle['precio_unitario'],
                        $descuentoDetalle,
                        $subtotalFinal
                    ], 'iiiddd');
                    
                    if (!$resultadoDetalle['success']) {
                        throw new Exception("Error al insertar detalle: " . $resultadoDetalle['error']);
                    }
                    
                    // Actualizar stock (restar cantidad vendida)
                    $this->actualizarStockProducto($detalle['producto_id'], -$detalle['cantidad'], 'Salida', $numeroVenta, $usuarioId);
                }
                
                $this->confirmarTransaccion();
                
                logMessage("Venta creada: {$numeroVenta}", 'INFO');
                
                return [
                    'success' => true,
                    'message' => 'Venta creada correctamente',
                    'id' => $ventaId,
                    'numero_venta' => $numeroVenta
                ];
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al crear venta: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear venta: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualizar venta
     */
    public function actualizar($id, $datos) {
        try {
            $this->iniciarTransaccion();
            
            try {
                // Obtener venta actual
                $ventaActual = $this->obtenerPorId($id);
                if (!$ventaActual) {
                    throw new Exception("Venta no encontrada");
                }
                
                // Solo se pueden actualizar ventas pendientes
                if ($ventaActual['estado'] !== 'Pendiente') {
                    throw new Exception("Solo se pueden editar ventas pendientes");
                }
                
                // Calcular totales si hay detalles
                if (isset($datos['detalles']) && is_array($datos['detalles'])) {
                    $subtotal = 0;
                    foreach ($datos['detalles'] as $detalle) {
                        $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                        $subtotalDetalle -= $detalle['descuento'] ?? 0;
                        $subtotal += $subtotalDetalle;
                    }
                    $descuento = $datos['descuento'] ?? 0;
                    $impuestos = $datos['impuestos'] ?? 0;
                    $total = $subtotal - $descuento + $impuestos;
                } else {
                    $subtotal = $datos['subtotal'] ?? $ventaActual['subtotal'];
                    $descuento = $datos['descuento'] ?? $ventaActual['descuento'];
                    $impuestos = $datos['impuestos'] ?? $ventaActual['impuestos'];
                    $total = $datos['total'] ?? $ventaActual['total'];
                }
                
                // Limpiar datos
                $datos = $this->limpiarDatos($datos);
                
                // Actualizar venta principal
                $sql = "UPDATE ventas 
                        SET cliente_id = ?, fecha_venta = ?, subtotal = ?, 
                            descuento = ?, impuestos = ?, total = ?, metodo_pago = ?, 
                            estado = ?, observaciones = ?, fecha_modificacion = NOW() 
                        WHERE id = ?";
                
                $resultado = $this->ejecutar($sql, [
                    !empty($datos['cliente_id']) ? $datos['cliente_id'] : null,
                    $datos['fecha_venta'] ?? $ventaActual['fecha_venta'],
                    $subtotal,
                    $descuento,
                    $impuestos,
                    $total,
                    $datos['metodo_pago'] ?? $ventaActual['metodo_pago'],
                    $datos['estado'] ?? $ventaActual['estado'],
                    $datos['observaciones'] ?? $ventaActual['observaciones'],
                    $id
                ], 'isddddssi');
                
                if (!$resultado['success']) {
                    throw new Exception($resultado['error']);
                }
                
                // Actualizar detalles si se proporcionan
                if (isset($datos['detalles']) && is_array($datos['detalles'])) {
                    // Eliminar detalles actuales
                    $this->ejecutar("DELETE FROM venta_detalles WHERE venta_id = ?", [$id], 'i');
                    
                    // Insertar nuevos detalles
                    foreach ($datos['detalles'] as $detalle) {
                        $subtotalDetalle = $detalle['cantidad'] * $detalle['precio_unitario'];
                        $descuentoDetalle = $detalle['descuento'] ?? 0;
                        $subtotalFinal = $subtotalDetalle - $descuentoDetalle;
                        
                        $sqlDetalle = "INSERT INTO venta_detalles 
                                       (venta_id, producto_id, cantidad, precio_unitario, descuento, subtotal) 
                                       VALUES (?, ?, ?, ?, ?, ?)";
                        
                        $this->ejecutar($sqlDetalle, [
                            $id,
                            $detalle['producto_id'],
                            $detalle['cantidad'],
                            $detalle['precio_unitario'],
                            $descuentoDetalle,
                            $subtotalFinal
                        ], 'iiiddd');
                    }
                }
                
                $this->confirmarTransaccion();
                
                logMessage("Venta actualizada ID: {$id}", 'INFO');
                
                return [
                    'success' => true,
                    'message' => 'Venta actualizada correctamente'
                ];
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al actualizar venta: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar venta: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Cambiar estado de la venta
     */
    public function cambiarEstado($id, $estado) {
        try {
            $venta = $this->obtenerPorId($id);
            if (!$venta) {
                return [
                    'success' => false,
                    'message' => 'Venta no encontrada'
                ];
            }
            
            // Si se cancela una venta completada, devolver stock
            if ($venta['estado'] === 'Completada' && $estado === 'Cancelada') {
                $this->iniciarTransaccion();
                try {
                    $usuarioId = $_SESSION['usuario_id'] ?? 1;
                    foreach ($venta['detalles'] as $detalle) {
                        $this->actualizarStockProducto($detalle['producto_id'], $detalle['cantidad'], 'Entrada', $venta['numero_venta'] . '-REV', $usuarioId);
                    }
                    $this->confirmarTransaccion();
                } catch (Exception $e) {
                    $this->revertirTransaccion();
                    throw $e;
                }
            }
            
            return $this->actualizar($id, ['estado' => $estado]);
        } catch (Exception $e) {
            logMessage("Error al cambiar estado venta: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Eliminar venta
     */
    public function eliminar($id) {
        try {
            $venta = $this->obtenerPorId($id);
            if (!$venta) {
                return [
                    'success' => false,
                    'message' => 'Venta no encontrada'
                ];
            }
            
            // Solo se pueden eliminar ventas pendientes
            if ($venta['estado'] === 'Completada') {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar una venta completada. Use cancelar en su lugar.'
                ];
            }
            
            $this->iniciarTransaccion();
            
            try {
                // Eliminar detalles
                $this->ejecutar("DELETE FROM venta_detalles WHERE venta_id = ?", [$id], 'i');
                
                // Eliminar venta
                $resultado = $this->ejecutar("DELETE FROM ventas WHERE id = ?", [$id], 'i');
                
                if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                    $this->confirmarTransaccion();
                    logMessage("Venta eliminada ID: {$id}", 'INFO');
                    return [
                        'success' => true,
                        'message' => 'Venta eliminada correctamente'
                    ];
                } else {
                    throw new Exception("No se pudo eliminar la venta");
                }
                
            } catch (Exception $e) {
                $this->revertirTransaccion();
                throw $e;
            }
            
        } catch (Exception $e) {
            logMessage("Error al eliminar venta: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar venta'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de ventas
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total ventas
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM ventas");
            $stats['total'] = $result['total'];
            
            // Ventas por estado
            $result = $this->consultar("SELECT estado, COUNT(*) as cantidad FROM ventas GROUP BY estado");
            foreach ($result as $row) {
                $stats['por_estado'][$row['estado']] = $row['cantidad'];
            }
            
            // Total vendido
            $result = $this->consultarUno("SELECT SUM(total) as total_vendido FROM ventas WHERE estado = 'Completada'");
            $stats['total_vendido'] = $result['total_vendido'] ?? 0;
            
            // Ventas hoy
            $result = $this->consultarUno("SELECT COUNT(*) as hoy FROM ventas WHERE DATE(fecha_venta) = CURRENT_DATE()");
            $stats['hoy'] = $result['hoy'];
            
            // Ventas este mes
            $result = $this->consultarUno("
                SELECT COUNT(*) as mes_actual 
                FROM ventas 
                WHERE MONTH(fecha_venta) = MONTH(CURRENT_DATE()) 
                AND YEAR(fecha_venta) = YEAR(CURRENT_DATE())
            ");
            $stats['mes_actual'] = $result['mes_actual'];
            
            // Ventas por método de pago
            $result = $this->consultar("SELECT metodo_pago, COUNT(*) as cantidad FROM ventas WHERE estado = 'Completada' GROUP BY metodo_pago");
            foreach ($result as $row) {
                $stats['por_metodo_pago'][$row['metodo_pago']] = $row['cantidad'];
            }
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas ventas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Verificar stock disponible
     */
    private function verificarStock($productoId, $cantidad) {
        try {
            $producto = $this->consultarUno("SELECT stock FROM productos WHERE id = ?", [$productoId], 'i');
            return $producto && $producto['stock'] >= $cantidad;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Generar número de venta único
     */
    private function generarNumeroVenta() {
        $fecha = date('Ymd');
        $ultimoNumero = $this->consultarUno("
            SELECT numero_venta 
            FROM ventas 
            WHERE numero_venta LIKE 'V{$fecha}%' 
            ORDER BY numero_venta DESC 
            LIMIT 1
        ");
        
        if ($ultimoNumero) {
            $secuencial = intval(substr($ultimoNumero['numero_venta'], -4)) + 1;
        } else {
            $secuencial = 1;
        }
        
        return 'V' . $fecha . str_pad($secuencial, 4, '0', STR_PAD_LEFT);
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
            $nuevoStock = $stockAnterior + ($tipoMovimiento === 'Entrada' ? $cantidad : $cantidad);
            
            if ($nuevoStock < 0) {
                throw new Exception("Stock insuficiente para el producto");
            }
            
            // Actualizar stock del producto
            $this->ejecutar("UPDATE productos SET stock = ? WHERE id = ?", [$nuevoStock, $productoId], 'ii');
            
            // Registrar movimiento de inventario
            $this->ejecutar("
                INSERT INTO inventario_movimientos 
                (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, referencia, motivo, fecha) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Venta', NOW())
            ", [
                $productoId, $usuarioId, $tipoMovimiento, abs($cantidad), 
                $stockAnterior, $nuevoStock, $referencia
            ], 'iisiiis');
            
        } catch (Exception $e) {
            throw new Exception("Error al actualizar stock: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener ventas por rango de fechas
     */
    public function obtenerPorFechas($fechaInicio, $fechaFin) {
        try {
            $sql = "SELECT v.*, 
                           c.nombre as cliente_nombre,
                           c.apellido as cliente_apellido,
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido
                    FROM ventas v
                    LEFT JOIN clientes c ON v.cliente_id = c.id
                    LEFT JOIN usuarios u ON v.usuario_id = u.id
                    WHERE v.fecha_venta BETWEEN ? AND ?
                    ORDER BY v.fecha_venta DESC";
            
            return $this->consultar($sql, [$fechaInicio, $fechaFin], 'ss');
        } catch (Exception $e) {
            logMessage("Error al obtener ventas por fechas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener ventas por cliente
     */
    public function obtenerPorCliente($clienteId) {
        try {
            $sql = "SELECT v.*, 
                           u.nombre as usuario_nombre,
                           u.apellido as usuario_apellido,
                           COUNT(vd.id) as total_items
                    FROM ventas v
                    LEFT JOIN usuarios u ON v.usuario_id = u.id
                    LEFT JOIN venta_detalles vd ON v.id = vd.venta_id
                    WHERE v.cliente_id = ?
                    GROUP BY v.id
                    ORDER BY v.fecha_venta DESC";
            
            return $this->consultar($sql, [$clienteId], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener ventas por cliente: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener productos más vendidos
     */
    public function obtenerProductosMasVendidos($limite = 10) {
        try {
            $sql = "SELECT p.id, p.codigo, p.nombre,
                           SUM(vd.cantidad) as total_vendido,
                           COUNT(DISTINCT v.id) as ventas_count,
                           SUM(vd.subtotal) as total_ingresos
                    FROM venta_detalles vd
                    INNER JOIN productos p ON vd.producto_id = p.id
                    INNER JOIN ventas v ON vd.venta_id = v.id
                    WHERE v.estado = 'Completada'
                    GROUP BY p.id, p.codigo, p.nombre
                    ORDER BY total_vendido DESC
                    LIMIT ?";
            
            return $this->consultar($sql, [$limite], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener productos más vendidos: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener reporte de ventas por período
     */
    public function obtenerReportePorPeriodo($fechaInicio, $fechaFin) {
        try {
            $resumen = [];
            
            // Resumen general
            $sql = "SELECT 
                        COUNT(*) as total_ventas,
                        SUM(total) as total_ingresos,
                        AVG(total) as ticket_promedio,
                        SUM(CASE WHEN estado = 'Completada' THEN 1 ELSE 0 END) as ventas_completadas,
                        SUM(CASE WHEN estado = 'Cancelada' THEN 1 ELSE 0 END) as ventas_canceladas
                    FROM ventas 
                    WHERE fecha_venta BETWEEN ? AND ?";
            
            $resumen['general'] = $this->consultarUno($sql, [$fechaInicio, $fechaFin], 'ss');
            
            // Ventas por día
            $sql = "SELECT 
                        DATE(fecha_venta) as fecha,
                        COUNT(*) as cantidad_ventas,
                        SUM(total) as total_dia
                    FROM ventas 
                    WHERE fecha_venta BETWEEN ? AND ? AND estado = 'Completada'
                    GROUP BY DATE(fecha_venta)
                    ORDER BY fecha ASC";
            
            $resumen['por_dia'] = $this->consultar($sql, [$fechaInicio, $fechaFin], 'ss');
            
            // Ventas por método de pago
            $sql = "SELECT 
                        metodo_pago,
                        COUNT(*) as cantidad,
                        SUM(total) as total_monto
                    FROM ventas 
                    WHERE fecha_venta BETWEEN ? AND ? AND estado = 'Completada'
                    GROUP BY metodo_pago
                    ORDER BY total_monto DESC";
            
            $resumen['por_metodo_pago'] = $this->consultar($sql, [$fechaInicio, $fechaFin], 'ss');
            
            return $resumen;
        } catch (Exception $e) {
            logMessage("Error al obtener reporte de ventas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
}