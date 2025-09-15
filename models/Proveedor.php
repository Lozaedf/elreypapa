<?php
/**
 * Modelo Proveedor
 * El Rey Papas
 */

class Proveedor extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todos los proveedores
     */
    public function obtenerTodos($activos = true) {
        try {
            $sql = "SELECT * FROM proveedores";
            
            if ($activos) {
                $sql .= " WHERE estado = 1";
            }
            
            $sql .= " ORDER BY nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener proveedores: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener proveedor por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT * FROM proveedores WHERE id = ?";
            return $this->consultarUno($sql, [$id], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener proveedor ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Crear nuevo proveedor
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['nombre'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'El nombre del proveedor es requerido'
                ];
            }
            
            // Validar email si se proporciona
            if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                return [
                    'success' => false,
                    'message' => 'El formato del email no es válido'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "INSERT INTO proveedores 
                    (nombre, contacto, telefono, email, direccion, cuit, estado, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['contacto'] ?? null,
                $datos['telefono'] ?? null,
                $datos['email'] ?? null,
                $datos['direccion'] ?? null,
                $datos['cuit'] ?? null,
                $datos['estado'] ?? 1
            ], 'ssssssi');
            
            if ($resultado['success']) {
                logMessage("Proveedor creado: " . $datos['nombre'], 'INFO');
                return [
                    'success' => true,
                    'message' => 'Proveedor creado correctamente',
                    'id' => $resultado['insert_id']
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al crear proveedor: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear proveedor'
            ];
        }
    }
    
    /**
     * Actualizar proveedor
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
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "UPDATE proveedores 
                    SET nombre = ?, contacto = ?, telefono = ?, email = ?, 
                        direccion = ?, cuit = ?, estado = ?, fecha_modificacion = NOW() 
                    WHERE id = ?";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['contacto'] ?? null,
                $datos['telefono'] ?? null,
                $datos['email'] ?? null,
                $datos['direccion'] ?? null,
                $datos['cuit'] ?? null,
                $datos['estado'] ?? 1,
                $id
            ], 'ssssssii');
            
            if ($resultado['success']) {
                logMessage("Proveedor actualizado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Proveedor actualizado correctamente'
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al actualizar proveedor: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar proveedor'
            ];
        }
    }
    
    /**
     * Cambiar estado del proveedor
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE proveedores SET estado = ?, fecha_modificacion = NOW() WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$estado, $id], 'ii');
            
            if ($resultado['success']) {
                $accion = $estado ? 'activado' : 'desactivado';
                logMessage("Proveedor {$accion} ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => "Proveedor {$accion} correctamente"
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al cambiar estado proveedor: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Eliminar proveedor
     */
    public function eliminar($id) {
        try {
            // Verificar si tiene productos o compras asociados
            $productos = $this->consultarUno("SELECT COUNT(*) as count FROM productos WHERE proveedor_id = ?", [$id], 'i');
            $compras = $this->consultarUno("SELECT COUNT(*) as count FROM compras WHERE proveedor_id = ?", [$id], 'i');
            
            if ($productos['count'] > 0 || $compras['count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar: tiene productos o compras asociados'
                ];
            }
            
            $sql = "DELETE FROM proveedores WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$id], 'i');
            
            if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                logMessage("Proveedor eliminado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Proveedor eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Proveedor no encontrado'
                ];
            }
        } catch (Exception $e) {
            logMessage("Error al eliminar proveedor: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar proveedor'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de proveedores
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total proveedores
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM proveedores");
            $stats['total'] = $result['total'];
            
            // Proveedores activos
            $result = $this->consultarUno("SELECT COUNT(*) as activos FROM proveedores WHERE estado = 1");
            $stats['activos'] = $result['activos'];
            
            // Proveedores con productos
            $result = $this->consultarUno("
                SELECT COUNT(DISTINCT proveedor_id) as con_productos 
                FROM productos 
                WHERE proveedor_id IS NOT NULL AND estado = 1
            ");
            $stats['con_productos'] = $result['con_productos'];
            
            // Proveedores con compras
            $result = $this->consultarUno("
                SELECT COUNT(DISTINCT proveedor_id) as con_compras 
                FROM compras
            ");
            $stats['con_compras'] = $result['con_compras'];
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas proveedores: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener proveedores con conteo de productos y compras
     */
    public function obtenerConEstadisticas() {
        try {
            $sql = "SELECT p.*, 
                           COUNT(DISTINCT prod.id) as total_productos,
                           COUNT(DISTINCT c.id) as total_compras,
                           COALESCE(SUM(c.total), 0) as total_comprado
                    FROM proveedores p
                    LEFT JOIN productos prod ON p.id = prod.proveedor_id
                    LEFT JOIN compras c ON p.id = c.proveedor_id
                    GROUP BY p.id
                    ORDER BY p.nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener proveedores con estadísticas: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Buscar proveedores
     */
    public function buscar($termino, $limite = 50) {
        try {
            $termino = "%{$termino}%";
            
            $sql = "SELECT * FROM proveedores 
                    WHERE (nombre LIKE ? OR contacto LIKE ? OR email LIKE ?) 
                          AND estado = 1
                    ORDER BY nombre ASC
                    LIMIT ?";
            
            return $this->consultar($sql, [$termino, $termino, $termino, $limite], 'sssi');
        } catch (Exception $e) {
            logMessage("Error en búsqueda de proveedores: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
}