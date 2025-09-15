<?php
/**
 * Modelo Cliente
 * El Rey Papas
 */

class Cliente extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todos los clientes
     */
    public function obtenerTodos($activos = true) {
        try {
            $sql = "SELECT * FROM clientes";
            
            if ($activos) {
                $sql .= " WHERE estado = 1";
            }
            
            $sql .= " ORDER BY apellido ASC, nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener clientes: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener cliente por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT * FROM clientes WHERE id = ?";
            return $this->consultarUno($sql, [$id], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener cliente ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Crear nuevo cliente
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['nombre', 'apellido'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'Nombre y apellido son requeridos'
                ];
            }
            
            // Validar email si se proporciona
            if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'El formato del email no es válido'
                ];
            }
            
            // Verificar documento único si se proporciona
            if (!empty($datos['documento']) && $this->existeDocumento($datos['documento'])) {
                return [
                    'success' => false,
                    'message' => 'Ya existe un cliente con ese documento'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "INSERT INTO clientes 
                    (nombre, apellido, documento, telefono, email, direccion, estado, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['apellido'],
                $datos['documento'] ?? null,
                $datos['telefono'] ?? null,
                $datos['email'] ?? null,
                $datos['direccion'] ?? null,
                $datos['estado'] ?? 1
            ], 'ssssssi');
            
            if ($resultado['success']) {
                logMessage("Cliente creado: " . $datos['nombre'] . ' ' . $datos['apellido'], 'INFO');
                return [
                    'success' => true,
                    'message' => 'Cliente creado correctamente',
                    'id' => $resultado['insert_id']
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al crear cliente: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear cliente'
            ];
        }
    }
    
    /**
     * Actualizar cliente
     */
    public function actualizar($id, $datos) {
        try {
            // Validar email si se proporciona
            if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'El formato del email no es válido'
                ];
            }
            
            // Verificar documento único si se proporciona
            if (!empty($datos['documento']) && $this->existeDocumento($datos['documento'], $id)) {
                return [
                    'success' => false,
                    'message' => 'Ya existe un cliente con ese documento'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "UPDATE clientes 
                    SET nombre = ?, apellido = ?, documento = ?, telefono = ?, 
                        email = ?, direccion = ?, estado = ?, fecha_modificacion = NOW() 
                    WHERE id = ?";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['apellido'],
                $datos['documento'] ?? null,
                $datos['telefono'] ?? null,
                $datos['email'] ?? null,
                $datos['direccion'] ?? null,
                $datos['estado'] ?? 1,
                $id
            ], 'ssssssii');
            
            if ($resultado['success']) {
                logMessage("Cliente actualizado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Cliente actualizado correctamente'
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al actualizar cliente: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar cliente'
            ];
        }
    }
    
    /**
     * Cambiar estado del cliente
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE clientes SET estado = ?, fecha_modificacion = NOW() WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$estado, $id], 'ii');
            
            if ($resultado['success']) {
                $accion = $estado ? 'activado' : 'desactivado';
                logMessage("Cliente {$accion} ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => "Cliente {$accion} correctamente"
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al cambiar estado cliente: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Eliminar cliente
     */
    public function eliminar($id) {
        try {
            // Verificar si tiene ventas asociadas
            $ventas = $this->consultarUno("SELECT COUNT(*) as count FROM ventas WHERE cliente_id = ?", [$id], 'i');
            
            if ($ventas['count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar: tiene ventas asociadas'
                ];
            }
            
            $sql = "DELETE FROM clientes WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$id], 'i');
            
            if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                logMessage("Cliente eliminado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Cliente eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ];
            }
        } catch (Exception $e) {
            logMessage("Error al eliminar cliente: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar cliente'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de clientes
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total clientes
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM clientes");
            $stats['total'] = $result['total'];
            
            // Clientes activos
            $result = $this->consultarUno("SELECT COUNT(*) as activos FROM clientes WHERE estado = 1");
            $stats['activos'] = $result['activos'];
            
            // Clientes con ventas
            $result = $this->consultarUno("
                SELECT COUNT(DISTINCT cliente_id) as con_ventas 
                FROM ventas 
                WHERE cliente_id IS NOT NULL
            ");
            $stats['con_ventas'] = $result['con_ventas'];
            
            // Clientes registrados este mes
            $result = $this->consultarUno("
                SELECT COUNT(*) as nuevos_mes 
                FROM clientes 
                WHERE MONTH(fecha_registro) = MONTH(CURRENT_DATE()) 
                AND YEAR(fecha_registro) = YEAR(CURRENT_DATE())
            ");
            $stats['nuevos_mes'] = $result['nuevos_mes'];
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas clientes: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener clientes con estadísticas de ventas
     */
    public function obtenerConVentas() {
        try {
            $sql = "SELECT c.*, 
                           COUNT(v.id) as total_ventas,
                           COALESCE(SUM(v.total), 0) as total_comprado,
                           MAX(v.fecha_venta) as ultima_compra
                    FROM clientes c
                    LEFT JOIN ventas v ON c.id = v.cliente_id
                    GROUP BY c.id
                    ORDER BY c.apellido ASC, c.nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener clientes con ventas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Buscar clientes
     */
    public function buscar($termino, $limite = 50) {
        try {
            $termino