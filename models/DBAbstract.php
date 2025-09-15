<?php
/**
 * DBAbstract - Clase base para conexión a base de datos
 * El Rey Papas
 */

abstract class DBAbstract {
    protected $db;
    
    public function __construct() {
        $this->conectar();
    }
    
    /**
     * Establecer conexión a la base de datos
     */
    private function conectar() {
        try {
            $this->db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($this->db->connect_error) {
                throw new Exception("Error de conexión: " . $this->db->connect_error);
            }
            
            // Establecer charset UTF-8
            if (!$this->db->set_charset("utf8mb4")) {
                logMessage("Error al establecer charset: " . $this->db->error, 'WARNING');
            }
            
        } catch (Exception $e) {
            logMessage("Error fatal de base de datos: " . $e->getMessage(), 'ERROR');
            
            if (DEBUG_MODE) {
                die("Error de conexión a la base de datos: " . $e->getMessage());
            } else {
                die("Error interno del sistema. Por favor contacte al administrador.");
            }
        }
    }
    
    /**
     * Ejecutar consulta SELECT y devolver resultados
     */
    protected function consultar($sql, $params = [], $types = '') {
        try {
            if (empty($params)) {
                $result = $this->db->query($sql);
                if (!$result) {
                    throw new Exception("Error en consulta: " . $this->db->error);
                }
                return $result->fetch_all(MYSQLI_ASSOC);
            } else {
                $stmt = $this->db->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Error al preparar consulta: " . $this->db->error);
                }
                
                if (!empty($types)) {
                    $stmt->bind_param($types, ...$params);
                }
                
                if (!$stmt->execute()) {
                    throw new Exception("Error al ejecutar consulta: " . $stmt->error);
                }
                
                $result = $stmt->get_result();
                return $result->fetch_all(MYSQLI_ASSOC);
            }
        } catch (Exception $e) {
            logMessage("Error en consulta: " . $e->getMessage() . " | SQL: " . $sql, 'ERROR');
            return [];
        }
    }
    
    /**
     * Ejecutar consulta SELECT y devolver un solo registro
     */
    protected function consultarUno($sql, $params = [], $types = '') {
        $resultados = $this->consultar($sql, $params, $types);
        return !empty($resultados) ? $resultados[0] : null;
    }
    
    /**
     * Ejecutar consulta INSERT, UPDATE o DELETE
     */
    protected function ejecutar($sql, $params = [], $types = '') {
        try {
            if (empty($params)) {
                $result = $this->db->query($sql);
                if (!$result) {
                    throw new Exception("Error en ejecución: " . $this->db->error);
                }
                return [
                    'success' => true,
                    'affected_rows' => $this->db->affected_rows,
                    'insert_id' => $this->db->insert_id
                ];
            } else {
                $stmt = $this->db->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Error al preparar consulta: " . $this->db->error);
                }
                
                if (!empty($types)) {
                    $stmt->bind_param($types, ...$params);
                }
                
                if (!$stmt->execute()) {
                    throw new Exception("Error al ejecutar consulta: " . $stmt->error);
                }
                
                return [
                    'success' => true,
                    'affected_rows' => $stmt->affected_rows,
                    'insert_id' => $this->db->insert_id
                ];
            }
        } catch (Exception $e) {
            logMessage("Error en ejecución: " . $e->getMessage() . " | SQL: " . $sql, 'ERROR');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Iniciar transacción
     */
    protected function iniciarTransaccion() {
        return $this->db->begin_transaction();
    }
    
    /**
     * Confirmar transacción
     */
    protected function confirmarTransaccion() {
        return $this->db->commit();
    }
    
    /**
     * Revertir transacción
     */
    protected function revertirTransaccion() {
        return $this->db->rollback();
    }
    
    /**
     * Escapar cadena para prevenir inyección SQL
     */
    protected function escapar($string) {
        return $this->db->real_escape_string($string);
    }
    
    /**
     * Obtener último ID insertado
     */
    protected function ultimoId() {
        return $this->db->insert_id;
    }
    
    /**
     * Obtener número de filas afectadas
     */
    protected function filasAfectadas() {
        return $this->db->affected_rows;
    }
    
    /**
     * Validar campos requeridos
     */
    protected function validarRequeridos($datos, $camposRequeridos) {
        $faltantes = [];
        
        foreach ($camposRequeridos as $campo) {
            if (!isset($datos[$campo]) || empty(trim($datos[$campo]))) {
                $faltantes[] = $campo;
            }
        }
        
        return $faltantes;
    }
    
    /**
     * Limpiar y validar datos de entrada
     */
    protected function limpiarDatos($datos) {
        $limpios = [];
        
        foreach ($datos as $key => $value) {
            if (is_string($value)) {
                $limpios[$key] = trim($this->escapar($value));
            } elseif (is_numeric($value)) {
                $limpios[$key] = $value;
            } elseif (is_array($value)) {
                $limpios[$key] = $this->limpiarDatos($value);
            } else {
                $limpios[$key] = $value;
            }
        }
        
        return $limpios;
    }
    
    /**
     * Generar cláusula WHERE dinámicamente
     */
    protected function generarWhere($filtros) {
        if (empty($filtros)) {
            return ['', [], ''];
        }
        
        $condiciones = [];
        $params = [];
        $types = '';
        
        foreach ($filtros as $campo => $valor) {
            if ($valor !== null && $valor !== '') {
                if (is_string($valor) && strpos($valor, '%') !== false) {
                    $condiciones[] = "{$campo} LIKE ?";
                    $params[] = $valor;
                    $types .= 's';
                } else {
                    $condiciones[] = "{$campo} = ?";
                    $params[] = $valor;
                    $types .= is_numeric($valor) ? (is_int($valor) ? 'i' : 'd') : 's';
                }
            }
        }
        
        $where = empty($condiciones) ? '' : 'WHERE ' . implode(' AND ', $condiciones);
        
        return [$where, $params, $types];
    }
    
    /**
     * Obtener información de la tabla
     */
    protected function obtenerInfoTabla($tabla) {
        try {
            $sql = "DESCRIBE {$tabla}";
            return $this->consultar($sql);
        } catch (Exception $e) {
            logMessage("Error al obtener info de tabla {$tabla}: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Verificar si una tabla existe
     */
    protected function existeTabla($tabla) {
        try {
            $sql = "SHOW TABLES LIKE ?";
            $resultado = $this->consultar($sql, [$tabla], 's');
            return !empty($resultado);
        } catch (Exception $e) {
            logMessage("Error al verificar tabla {$tabla}: " . $e->getMessage(), 'ERROR');
            return false;
        }
    }
    
    /**
     * Cerrar conexión
     */
    public function cerrarConexion() {
        if ($this->db) {
            $this->db->close();
        }
    }
    
    /**
     * Destructor - cerrar conexión automáticamente
     */
    public function __destruct() {
        $this->cerrarConexion();
    }
}