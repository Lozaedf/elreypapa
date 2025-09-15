<?php
/**
 * Modelo Usuario
 * El Rey Papas
 */

class Usuario extends DBAbstract {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Autenticar usuario
     */
    public function login($usuario, $password) {
        try {
            $sql = "SELECT id, nombre, apellido, email, usuario, password, rol, estado, intentos_fallidos 
                    FROM usuarios 
                    WHERE (usuario = ? OR email = ?) AND estado = 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ss", $usuario, $usuario);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($userData = $result->fetch_assoc()) {
                // Verificar intentos fallidos (máximo 5)
                if ($userData['intentos_fallidos'] >= 5) {
                    return [
                        'success' => false,
                        'message' => 'Cuenta bloqueada por múltiples intentos fallidos. Contacte al administrador.'
                    ];
                }
                
                // Verificar contraseña
                if (password_verify($password, $userData['password'])) {
                    // Login exitoso - resetear intentos fallidos
                    $this->resetearIntentosFallidos($userData['id']);
                    
                    return [
                        'success' => true,
                        'message' => 'Login exitoso',
                        'data' => $userData
                    ];
                } else {
                    // Contraseña incorrecta - incrementar intentos fallidos
                    $this->incrementarIntentosFallidos($userData['id']);
                    
                    return [
                        'success' => false,
                        'message' => 'Credenciales incorrectas'
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => 'Usuario no encontrado o inactivo'
                ];
            }
        } catch (Exception $e) {
            logMessage("Error en login: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error interno del sistema'
            ];
        }
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT id, nombre, apellido, email, usuario, rol, estado, 
                           ultimo_login, fecha_registro 
                    FROM usuarios 
                    WHERE id = ?";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_assoc();
        } catch (Exception $e) {
            logMessage("Error al obtener usuario: " . $e->getMessage(), 'ERROR');
            return null;
        }
    }
    
    /**
     * Obtener todos los usuarios
     */
    public function obtenerTodos($activos = true) {
        try {
            $sql = "SELECT id, nombre, apellido, email, usuario, rol, estado, 
                           ultimo_login, fecha_registro 
                    FROM usuarios";
            
            if ($activos) {
                $sql .= " WHERE estado = 1";
            }
            
            $sql .= " ORDER BY apellido, nombre";
            
            $result = $this->db->query($sql);
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            logMessage("Error al obtener usuarios: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
    
    /**
     * Crear nuevo usuario
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            if (empty($datos['nombre']) || empty($datos['apellido']) || 
                empty($datos['usuario']) || empty($datos['email']) || 
                empty($datos['password'])) {
                return [
                    'success' => false,
                    'message' => 'Todos los campos son requeridos'
                ];
            }
            
            // Verificar que usuario y email no existan
            if ($this->existeUsuario($datos['usuario'], $datos['email'])) {
                return [
                    'success' => false,
                    'message' => 'El usuario o email ya están registrados'
                ];
            }
            
            // Hashear contraseña
            $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, estado, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, 1, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("sssssi", 
                $datos['nombre'], 
                $datos['apellido'], 
                $datos['usuario'], 
                $datos['email'], 
                $passwordHash, 
                $datos['rol']
            );
            
            if ($stmt->execute()) {
                logMessage("Usuario creado: " . $datos['usuario'], 'INFO');
                return [
                    'success' => true,
                    'message' => 'Usuario creado correctamente',
                    'id' => $this->db->insert_id
                ];
            } else {
                throw new Exception($stmt->error);
            }
        } catch (Exception $e) {
            logMessage("Error al crear usuario: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al crear usuario'
            ];
        }
    }
    
    /**
     * Actualizar usuario
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que usuario y email no existan para otro usuario
            if ($this->existeUsuario($datos['usuario'], $datos['email'], $id)) {
                return [
                    'success' => false,
                    'message' => 'El usuario o email ya están registrados'
                ];
            }
            
            if (!empty($datos['password'])) {
                // Actualizar con nueva contraseña
                $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios 
                        SET nombre = ?, apellido = ?, usuario = ?, email = ?, 
                            password = ?, rol = ?, fecha_modificacion = NOW() 
                        WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("sssssii", 
                    $datos['nombre'], 
                    $datos['apellido'], 
                    $datos['usuario'], 
                    $datos['email'], 
                    $passwordHash, 
                    $datos['rol'], 
                    $id
                );
            } else {
                // Actualizar sin cambiar contraseña
                $sql = "UPDATE usuarios 
                        SET nombre = ?, apellido = ?, usuario = ?, email = ?, 
                            rol = ?, fecha_modificacion = NOW() 
                        WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->bind_param("ssssii", 
                    $datos['nombre'], 
                    $datos['apellido'], 
                    $datos['usuario'], 
                    $datos['email'], 
                    $datos['rol'], 
                    $id
                );
            }
            
            if ($stmt->execute()) {
                logMessage("Usuario actualizado ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => 'Usuario actualizado correctamente'
                ];
            } else {
                throw new Exception($stmt->error);
            }
        } catch (Exception $e) {
            logMessage("Error al actualizar usuario: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al actualizar usuario'
            ];
        }
    }
    
    /**
     * Cambiar estado del usuario
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE usuarios SET estado = ?, fecha_modificacion = NOW() WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ii", $estado, $id);
            
            if ($stmt->execute()) {
                $accion = $estado ? 'activado' : 'desactivado';
                logMessage("Usuario {$accion} ID: {$id}", 'INFO');
                return [
                    'success' => true,
                    'message' => "Usuario {$accion} correctamente"
                ];
            } else {
                throw new Exception($stmt->error);
            }
        } catch (Exception $e) {
            logMessage("Error al cambiar estado usuario: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Error al cambiar estado'
            ];
        }
    }
    
    /**
     * Actualizar último login
     */
    public function actualizarUltimoLogin($id) {
        try {
            $sql = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
        } catch (Exception $e) {
            logMessage("Error al actualizar último login: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Verificar si existe usuario o email
     */
    private function existeUsuario($usuario, $email, $excluirId = null) {
        try {
            $sql = "SELECT id FROM usuarios WHERE (usuario = ? OR email = ?)";
            $params = [$usuario, $email];
            $types = "ss";
            
            if ($excluirId) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
                $types .= "i";
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->num_rows > 0;
        } catch (Exception $e) {
            logMessage("Error al verificar usuario existente: " . $e->getMessage(), 'ERROR');
            return true; // Por seguridad, asumir que existe
        }
    }
    
    /**
     * Incrementar intentos fallidos
     */
    private function incrementarIntentosFallidos($id) {
        try {
            $sql = "UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
        } catch (Exception $e) {
            logMessage("Error al incrementar intentos fallidos: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Resetear intentos fallidos
     */
    private function resetearIntentosFallidos($id) {
        try {
            $sql = "UPDATE usuarios SET intentos_fallidos = 0 WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
        } catch (Exception $e) {
            logMessage("Error al resetear intentos fallidos: " . $e->getMessage(), 'ERROR');
        }
    }
    
    /**
     * Obtener estadísticas de usuarios
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];
            
            // Total usuarios
            $result = $this->db->query("SELECT COUNT(*) as total FROM usuarios");
            $stats['total'] = $result->fetch_assoc()['total'];
            
            // Usuarios activos
            $result = $this->db->query("SELECT COUNT(*) as activos FROM usuarios WHERE estado = 1");
            $stats['activos'] = $result->fetch_assoc()['activos'];
            
            // Usuarios por rol
            $result = $this->db->query("SELECT rol, COUNT(*) as cantidad FROM usuarios GROUP BY rol");
            $stats['por_rol'] = [];
            while ($row = $result->fetch_assoc()) {
                $stats['por_rol'][$row['rol']] = $row['cantidad'];
            }
            
            // Últimos logins (últimos 7 días)
            $result = $this->db->query("SELECT COUNT(*) as recientes FROM usuarios WHERE ultimo_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stats['logins_recientes'] = $result->fetch_assoc()['recientes'];
            
            return $stats;
        } catch (Exception $e) {
            logMessage("Error al obtener estadísticas usuarios: " . $e->getMessage(), 'ERROR');
            return [];
        }
    }
}