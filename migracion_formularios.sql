-- =====================================================
-- MIGRACION: Tabla formularios
-- Ejecutar este script si la base ya existia
-- antes de agregar la tabla de formularios.
-- =====================================================

USE nutricion;

-- Crear tabla formularios
CREATE TABLE IF NOT EXISTS formularios (
    id_formulario INT AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_formulario)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Insertar formulario por defecto
INSERT IGNORE INTO formularios (id_formulario, titulo, descripcion, activo) VALUES
(1, 'Evaluacion Nutricional Basica', 'Formulario de evaluacion de habitos alimenticios para la catedra de Nutricion.', 1);

-- Agregar columna id_formulario a preguntas (si no existe)
SET @exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = 'nutricion' AND TABLE_NAME = 'preguntas' AND COLUMN_NAME = 'id_formulario'
);
SET @sql = IF(@exists = 0,
    'ALTER TABLE preguntas ADD COLUMN id_formulario INT NOT NULL DEFAULT 1 AFTER id_pregunta',
    'SELECT "Columna id_formulario ya existe en preguntas"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar FK a preguntas
SET @fk_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = 'nutricion' AND TABLE_NAME = 'preguntas' AND CONSTRAINT_NAME = 'fk_preguntas_formulario'
);
SET @fk_sql = IF(@fk_exists = 0,
    'ALTER TABLE preguntas ADD CONSTRAINT fk_preguntas_formulario FOREIGN KEY (id_formulario) REFERENCES formularios(id_formulario) ON DELETE CASCADE',
    'SELECT "FK fk_preguntas_formulario ya existe"'
);
PREPARE fkstmt FROM @fk_sql;
EXECUTE fkstmt;
DEALLOCATE PREPARE fkstmt;

-- Agregar columna id_formulario a encuestados (si no existe)
SET @exists2 = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = 'nutricion' AND TABLE_NAME = 'encuestados' AND COLUMN_NAME = 'id_formulario'
);
SET @sql2 = IF(@exists2 = 0,
    'ALTER TABLE encuestados ADD COLUMN id_formulario INT NOT NULL DEFAULT 1 AFTER id_sesion',
    'SELECT "Columna id_formulario ya existe en encuestados"'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Agregar FK a encuestados
SET @fk2_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = 'nutricion' AND TABLE_NAME = 'encuestados' AND CONSTRAINT_NAME = 'fk_encuestados_formulario'
);
SET @fk_sql2 = IF(@fk2_exists = 0,
    'ALTER TABLE encuestados ADD CONSTRAINT fk_encuestados_formulario FOREIGN KEY (id_formulario) REFERENCES formularios(id_formulario)',
    'SELECT "FK fk_encuestados_formulario ya existe"'
);
PREPARE fkstmt2 FROM @fk_sql2;
EXECUTE fkstmt2;
DEALLOCATE PREPARE fkstmt2;

-- =====================================================
-- MIGRACION: Hashear contrasena del admin
-- =====================================================

-- Ampliar columna contrasena a 255 si es menor
SET @col_len = (
    SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = 'nutricion' AND TABLE_NAME = 'usuarios_admin' AND COLUMN_NAME = 'contraseña'
);
SET @alter_len = IF(@col_len < 255,
    'ALTER TABLE usuarios_admin MODIFY COLUMN contraseña VARCHAR(255) NOT NULL',
    'SELECT "Columna contrasena ya tiene suficiente longitud"'
);
PREPARE stmt_len FROM @alter_len;
EXECUTE stmt_len;
DEALLOCATE PREPARE stmt_len;

-- Actualizar contrasena a hash bcrypt (si aun no esta hasheada)
UPDATE usuarios_admin SET contraseña = '$2y$10$PQ3T2nCRKNEO8O0ChB5DTe4OBZ2OX96wMgApk1ip3KuwyCG/fHwh.'
WHERE contraseña NOT LIKE '$2y$%' AND nombre_usuario = 'adriduarte2604@gmail.com';
