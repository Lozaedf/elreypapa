<?php
/**
 * Modelo Categoria
 * El Rey Papas
 */

class Categoria extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Obtener todas las categorías
     */
    public function obtenerTodos($activos = true) {
        try {
            $sql = "SELECT * FROM categorias";
            
            if ($activos) {
                $sql .= " WHERE estado = 1";
            }
            
            $sql .= " ORDER BY nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener categorías: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener categoría por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT * FROM categorias WHERE id = ?";
            return $this->consultarUno($sql, [$id], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener categoría ID {$id}: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Crear nueva categoría
     */
    public function crear($datos) {
        try {
            // Validar campos requeridos
            $requeridos = ['nombre'];
            $faltantes = $this->validarRequeridos($datos, $requeridos);
            
            if (!empty($faltantes)) {
                return [
                    'success' => false,
                    'message' => 'El nombre de la categoría es requerido'
                ];
            }
            
            // Verificar que el nombre no exista
            if ($this->existeNombre($datos['nombre'])) {
                return [
                    'success' => false,
                    'message' => 'Ya existe una categoría con ese nombre'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "INSERT INTO categorias (nombre, descripcion, estado, fecha_registro) 
                    VALUES (?, ?, ?, NOW())";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['descripcion'] ?? null,
                $datos['estado'] ?? 1
            ], 'ssi');
            
            if ($resultado['success']) {
                logMessage("Categoría creada: " . $datos['nombre'], 'INFO');
                return [
                    'success' => true,
                    'message' => 'Categoría creada correctamente',
                    'id' => $resultado['insert_id']
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al crear categoría: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear categoría'
            ];
        }
    }
    
    /**
     * Actualizar categoría
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que el nombre no exista para otra categoría
            if (isset($datos['nombre']) && $this->existeNombre($datos['nombre'], $id)) {
                return [
                    'success' => false,
                    'message' => 'Ya existe una categoría con ese nombre'
                ];
            }
            
            // Limpiar datos
            $datos = $this->limpiarDatos($datos);
            
            $sql = "UPDATE categorias 
                    SET nombre = ?, descripcion = ?, estado = ?, fecha_modificacion = NOW() 
                    WHERE id = ?";
            
            $resultado = $this->ejecutar($sql, [
                $datos['nombre'],
                $datos['descripcion'] ?? null,
                $datos['estado'] ?? 1,
                $id
            ], 'ssii');
            
            if ($resultado['success']) {
                logMessage("Categoría actualizada ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Categoría actualizada correctamente'
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al actualizar categoría: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar categoría'
            ];
        }
    }
    
    /**
     * Cambiar estado de la categoría
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE categorias SET estado = ?, fecha_modificacion = NOW() WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$estado, $id], 'ii');
            
            if ($resultado['success']) {
                $accion = $estado ? 'activada' : 'desactivada';
                logMessage("Categoría {$accion} ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => "Categoría {$accion} correctamente"
                ];
            } else {
                throw new Exception($resultado['error']);
            }
        } catch (Exception $e) {
            logMessage("Error al cambiar estado categoría: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Eliminar categoría
     */
    public function eliminar($id) {
        try {
            // Verificar si tiene productos asociados
            $productos = $this->consultarUno("SELECT COUNT(*) as count FROM productos WHERE categoria_id = ?", [$id], 'i');
            
            if ($productos['count'] > 0) {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar: tiene productos asociados'
                ];
            }
            
            $sql = "DELETE FROM categorias WHERE id = ?";
            $resultado = $this->ejecutar($sql, [$id], 'i');
            
            if ($resultado['success'] && $resultado['affected_rows'] > 0) {
                logMessage("Categoría eliminada ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Categoría eliminada correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Categoría no encontrada'
                ];
            }
        } catch (Exception $e) {
            logMessage("Error al eliminar categoría: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al eliminar categoría'
            ];
        }
    }
    
    /**
     * Obtener estadísticas de categorías
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total categorías
            $result = $this->consultarUno("SELECT COUNT(*) as total FROM categorias");
            $stats['total'] = $result['total'];
            
            // Categorías activas
            $result = $this->consultarUno("SELECT COUNT(*) as activas FROM categorias WHERE estado = 1");
            $stats['activas'] = $result['activas'];
            
            // Categorías con productos
            $result = $this->consultarUno("
                SELECT COUNT(DISTINCT categoria_id) as con_productos 
                FROM productos 
                WHERE categoria_id IS NOT NULL AND estado = 1
            ");
            $stats['con_productos'] = $result['con_productos'];
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas categorías: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Obtener categorías con conteo de productos
     */
    public function obtenerConProductos() {
        try {
            $sql = "SELECT c.*, COUNT(p.id) as total_productos
                    FROM categorias c
                    LEFT JOIN productos p ON c.id = p.categoria_id AND p.estado = 1
                    GROUP BY c.id
                    ORDER BY c.nombre ASC";
            
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener categorías con productos: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Buscar categorías
     */
    public function buscar($termino, $limite = 50) {
        try {
            $termino = "%{$termino}%";
            
            $sql = "SELECT * FROM categorias 
                    WHERE (nombre LIKE ? OR descripcion LIKE ?) AND estado = 1
                    ORDER BY nombre ASC
                    LIMIT ?";
            
            return $this->consultar($sql, [$termino, $termino, $limite], 'ssi');
        } catch (Exception $e) {
            logMessage("Error en búsqueda de categorías: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Verificar si existe nombre
     */
    private function existeNombre($nombre, $excluirId = null) {
        try {
            $sql = "SELECT id FROM categorias WHERE LOWER(nombre) = LOWER(?)";
            $params = [$nombre];
            $types = 's';
            
            if ($excluirId) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
                $types .= 'i';
            }
            
            $resultado = $this->consultarUno($sql, $params, $types);
            return $resultado !== null;
        } catch (Exception $e) {
            logMessage("Error al verificar nombre existente: " . $e->getMessage(), 'ERROR');
            return true; // Por seguridad, asumir que existe
        }
    }
    
    /**
     * Obtener productos de una categoría
     */
    public function obtenerProductos($id, $soloActivos = true) {
        try {
            $sql = "SELECT p.*, pr.nombre as proveedor_nombre
                    FROM productos p
                    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                    WHERE p.categoria_id = ?";
            
            if ($soloActivos) {
                $sql .= " AND p.estado = 1";
            }
            
            $sql .= " ORDER BY p.nombre ASC";
            
            return $this->consultar($sql, [$id], 'i');
        } catch (Exception $e) {
            logMessage("Error al obtener productos de categoría: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
}