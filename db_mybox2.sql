CREATE DATABASE IF NOT EXISTS mybox2_db;

USE mybox2_db;


-- Tabla de Usuarios

CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username)
) ENGINE=InnoDB;


-- Tabla de Carpetas

CREATE TABLE IF NOT EXISTS carpetas (
    id_carpeta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    nombre_carpeta VARCHAR(255) NOT NULL,
    id_carpeta_padre INT NULL, -- NULL = carpeta raíz
    ruta_completa VARCHAR(1000), -- Para facilitar navegación
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_carpeta_padre) REFERENCES carpetas(id_carpeta) ON DELETE CASCADE,
    INDEX idx_usuario_carpeta (id_usuario, id_carpeta_padre),
    INDEX idx_ruta (ruta_completa(255))
) ENGINE=InnoDB;


-- Tabla de Archivos
-- archivos de hasta 20MB

CREATE TABLE IF NOT EXISTS archivos (
    id_archivo INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_carpeta INT NULL, -- NULL = raíz del usuario
    nombre_archivo VARCHAR(255) NOT NULL,
    comentario VARCHAR(50), -- Requisito: comentario de 50 caracteres
    tipo_documento VARCHAR(100), -- Tipo MIME (application/pdf, image/jpeg, etc)
    extension VARCHAR(10), -- .pdf, .docx, .jpg, etc
    tamano_bytes BIGINT NOT NULL, -- Tamaño en bytes
    tamano_mb DECIMAL(10,2), -- Tamaño en MB (calculado)
    contenido_archivo LONGBLOB NOT NULL, -- Almacena el archivo binario (hasta 4GB)
    fecha_almacenamiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_carpeta) REFERENCES carpetas(id_carpeta) ON DELETE CASCADE,
    INDEX idx_usuario_carpeta (id_usuario, id_carpeta),
    INDEX idx_nombre (nombre_archivo),
    INDEX idx_fecha (fecha_almacenamiento)
) ENGINE=InnoDB;


-- Tabla de Archivos Compartidos 

CREATE TABLE IF NOT EXISTS archivos_compartidos (
    id_compartido INT AUTO_INCREMENT PRIMARY KEY,
    id_archivo INT NOT NULL,
    id_usuario_propietario INT NOT NULL,
    id_usuario_compartido INT NOT NULL,
    fecha_compartido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    permisos ENUM('lectura', 'escritura') DEFAULT 'lectura',
    FOREIGN KEY (id_archivo) REFERENCES archivos(id_archivo) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario_propietario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario_compartido) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    UNIQUE KEY unique_share (id_archivo, id_usuario_compartido)
) ENGINE=InnoDB;


-- Datos de prueba 


-- usuario de prueba
-- Contraseña: "test123" (deberías usar password_hash en PHP)
INSERT INTO usuarios (username, password, email) VALUES 
('usuario_prueba', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'prueba@example.com');

-- Obtener el ID del usuario insertado
SET @id_usuario_prueba = LAST_INSERT_ID();

-- Crear carpeta raíz de ejemplo
INSERT INTO carpetas (id_usuario, nombre_carpeta, id_carpeta_padre, ruta_completa) VALUES 
(@id_usuario_prueba, 'Documentos', NULL, '/Documentos'),
(@id_usuario_prueba, 'Imágenes', NULL, '/Imágenes');


-- Vistas útiles


-- Vista para mostrar archivos con información legible
CREATE OR REPLACE VIEW vista_archivos AS
SELECT 
    a.id_archivo,
    a.id_usuario,
    u.username,
    a.id_carpeta,
    COALESCE(c.nombre_carpeta, 'Raíz') as carpeta,
    a.nombre_archivo,
    a.comentario,
    a.tipo_documento,
    a.extension,
    a.tamano_bytes,
    ROUND(a.tamano_bytes / 1048576, 2) as tamano_mb_calculado,
    DATE_FORMAT(a.fecha_almacenamiento, '%d/%m/%Y %H:%i') as fecha_formato,
    a.fecha_almacenamiento
FROM archivos a
INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
LEFT JOIN carpetas c ON a.id_carpeta = c.id_carpeta;

-- Vista para estructura de carpetas
CREATE OR REPLACE VIEW vista_carpetas AS
SELECT 
    c.id_carpeta,
    c.id_usuario,
    u.username,
    c.nombre_carpeta,
    c.id_carpeta_padre,
    COALESCE(cp.nombre_carpeta, 'Raíz') as carpeta_padre,
    c.ruta_completa,
    c.fecha_creacion,
    COUNT(a.id_archivo) as total_archivos
FROM carpetas c
INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
LEFT JOIN carpetas cp ON c.id_carpeta_padre = cp.id_carpeta
LEFT JOIN archivos a ON c.id_carpeta = a.id_carpeta
GROUP BY c.id_carpeta, c.id_usuario, u.username, c.nombre_carpeta, 
         c.id_carpeta_padre, cp.nombre_carpeta, c.ruta_completa, c.fecha_creacion;


-- Procedimientos almacenados 


DELIMITER $$

-- Procedimiento para insertar archivo
CREATE PROCEDURE sp_insertar_archivo(
    IN p_id_usuario INT,
    IN p_id_carpeta INT,
    IN p_nombre_archivo VARCHAR(255),
    IN p_comentario VARCHAR(50),
    IN p_tipo_documento VARCHAR(100),
    IN p_extension VARCHAR(10),
    IN p_tamano_bytes BIGINT,
    IN p_contenido_archivo LONGBLOB
)
BEGIN
    DECLARE v_tamano_mb DECIMAL(10,2);
    
    -- Calcular tamaño en MB
    SET v_tamano_mb = p_tamano_bytes / 1048576;
    
    -- Insertar archivo
    INSERT INTO archivos (
        id_usuario, 
        id_carpeta, 
        nombre_archivo, 
        comentario, 
        tipo_documento, 
        extension, 
        tamano_bytes, 
        tamano_mb, 
        contenido_archivo
    ) VALUES (
        p_id_usuario,
        p_id_carpeta,
        p_nombre_archivo,
        p_comentario,
        p_tipo_documento,
        p_extension,
        p_tamano_bytes,
        v_tamano_mb,
        p_contenido_archivo
    );
    
    SELECT LAST_INSERT_ID() as id_archivo;
END$$

-- Procedimiento para crear carpeta
CREATE PROCEDURE sp_crear_carpeta(
    IN p_id_usuario INT,
    IN p_nombre_carpeta VARCHAR(255),
    IN p_id_carpeta_padre INT
)
BEGIN
    DECLARE v_ruta_completa VARCHAR(1000);
    DECLARE v_ruta_padre VARCHAR(1000);
    
    -- Obtener ruta del padre si existe
    IF p_id_carpeta_padre IS NOT NULL THEN
        SELECT ruta_completa INTO v_ruta_padre 
        FROM carpetas 
        WHERE id_carpeta = p_id_carpeta_padre;
        
        SET v_ruta_completa = CONCAT(v_ruta_padre, '/', p_nombre_carpeta);
    ELSE
        SET v_ruta_completa = CONCAT('/', p_nombre_carpeta);
    END IF;
    
    -- Insertar carpeta
    INSERT INTO carpetas (
        id_usuario, 
        nombre_carpeta, 
        id_carpeta_padre, 
        ruta_completa
    ) VALUES (
        p_id_usuario,
        p_nombre_carpeta,
        p_id_carpeta_padre,
        v_ruta_completa
    );
    
    SELECT LAST_INSERT_ID() as id_carpeta;
END$$

DELIMITER ;