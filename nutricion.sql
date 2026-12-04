-- =====================================================
-- SISTEMA DE EVALUACION NUTRICIONAL
-- Catedra de Nutricion - Carrera de Enfermeria
-- =====================================================

CREATE DATABASE IF NOT EXISTS nutricion
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE nutricion;

-- =====================================================
-- Tabla: usuarios_admin
-- =====================================================

CREATE TABLE usuarios_admin (
    id_admin INT AUTO_INCREMENT,
    nombre_usuario VARCHAR(50) NOT NULL,
    contraseña VARCHAR(255) NOT NULL,

    PRIMARY KEY (id_admin),
    UNIQUE (nombre_usuario)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

INSERT INTO usuarios_admin (nombre_usuario, contraseña) VALUES (
    'admin@ejemplo.com',
    '$2y$10$PQ3T2nCRKNEO8O0ChB5DTe4OBZ2OX96wMgApk1ip3KuwyCG/fHwh.'
);

-- =====================================================
-- Tabla: formularios
-- =====================================================

CREATE TABLE formularios (
    id_formulario INT AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_formulario)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

INSERT INTO formularios (id_formulario, titulo, descripcion, activo) VALUES
(1, 'Evaluacion Nutricional Basica', 'Formulario de evaluacion de habitos alimenticios para la catedra de Nutricion.', 1);

-- =====================================================
-- Tabla: preguntas
-- =====================================================

CREATE TABLE preguntas (
    id_pregunta INT AUTO_INCREMENT,
    id_formulario INT NOT NULL DEFAULT 1,
    enunciado TEXT NOT NULL,

    PRIMARY KEY (id_pregunta),

    CONSTRAINT fk_preguntas_formulario
        FOREIGN KEY (id_formulario)
        REFERENCES formularios(id_formulario)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

INSERT INTO preguntas (id_pregunta, id_formulario, enunciado) VALUES
(1, 1, '¿Cuántas veces a la semana come comida rápida o alimentos fritos?'),
(2, 1, '¿Cuántas raciones de fruta y/o verdura come al día?'),
(3, 1, '¿Cuántos vasos de gaseosas o bebidas azucaradas bebe al día, en promedio?'),
(4, 1, '¿Cuántas veces por semana come legumbres, huevo, o carnes (pollo, pescado, cerdo o vaca)?'),
(5, 1, '¿Cuántas veces por semana come snacks, como papas fritas o golosinas?'),
(6, 1, '¿Añade sal a la comida en la mesa?'),
(7, 1, '¿Cuánto bebe de agua al día?');

-- =====================================================
-- Tabla: opciones
-- =====================================================

CREATE TABLE opciones (
    id_opcion INT AUTO_INCREMENT,
    id_pregunta INT NOT NULL,
    texto_opcion TEXT NOT NULL,
    puntos INT NOT NULL DEFAULT 0,

    PRIMARY KEY (id_opcion),

    CONSTRAINT fk_opciones_preguntas
        FOREIGN KEY (id_pregunta)
        REFERENCES preguntas(id_pregunta)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

INSERT INTO opciones (id_opcion, id_pregunta, texto_opcion, puntos) VALUES
(1, 1, 'Menos de 1 vez', 0),
(2, 1, '1-3 veces', 1),
(3, 1, 'Más de 4 veces', 2),

(4, 2, 'Cinco o más raciones', 0),
(5, 2, '3-4 raciones', 1),
(6, 2, '2 o menos raciones', 2),

(7, 3, 'Menos de 1', 0),
(8, 3, '1-2', 1),
(9, 3, '3 o más', 2),

(10, 4, '3 o más veces', 0),
(11, 4, '1-2 veces', 1),
(12, 4, 'Menos de 1 vez', 2),

(13, 5, '1 vez o menos', 0),
(14, 5, '2-3 veces', 1),
(15, 5, '4 o más veces', 2),

(16, 6, 'No', 0),
(17, 6, 'Casi nunca', 1),
(18, 6, 'Siempre', 2),

(19, 7, '2 litros', 0),
(20, 7, 'Entre 1 y 2 litros', 1),
(21, 7, 'Menos de 1 litro', 2);

-- =====================================================
-- Tabla: encuestados
-- =====================================================

CREATE TABLE encuestados (
    id_sesion VARCHAR(100) NOT NULL,
    id_formulario INT NOT NULL DEFAULT 1,
    edad INT,
    carrera VARCHAR(50),
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_sesion),

    CONSTRAINT fk_encuestados_formulario
        FOREIGN KEY (id_formulario)
        REFERENCES formularios(id_formulario)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- =====================================================
-- Tabla: respuestas
-- =====================================================

CREATE TABLE respuestas (
    id_respuesta INT AUTO_INCREMENT,
    id_sesion VARCHAR(100) NOT NULL,
    id_pregunta INT NOT NULL,
    id_opcion INT,
    fecha_respuesta DATETIME DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_respuesta),

    CONSTRAINT fk_respuestas_encuestados
        FOREIGN KEY (id_sesion)
        REFERENCES encuestados(id_sesion)
        ON DELETE CASCADE,

    CONSTRAINT fk_respuestas_preguntas
        FOREIGN KEY (id_pregunta)
        REFERENCES preguntas(id_pregunta)
        ON DELETE CASCADE,

    CONSTRAINT fk_respuestas_opciones
        FOREIGN KEY (id_opcion)
        REFERENCES opciones(id_opcion)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- =====================================================
-- Datos de prueba
-- =====================================================

INSERT INTO encuestados (id_sesion, id_formulario, edad, carrera, fecha_creacion)
VALUES
('demo-001', 1, 22, 'Enfermeria', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('demo-002', 1, 25, 'Analisis de Sistemas', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('demo-003', 1, 30, 'Recursos Humanos', DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO respuestas (id_sesion, id_pregunta, id_opcion) VALUES
-- demo-001 (puntaje: 2 - Sin Riesgo)
('demo-001', 1, 1),
('demo-001', 2, 4),
('demo-001', 3, 7),
('demo-001', 4, 10),
('demo-001', 5, 13),
('demo-001', 6, 16),
('demo-001', 7, 19),
-- demo-002 (puntaje: 5 - Riesgo Leve)
('demo-002', 1, 2),
('demo-002', 2, 5),
('demo-002', 3, 8),
('demo-002', 4, 11),
('demo-002', 5, 13),
('demo-002', 6, 16),
('demo-002', 7, 20),
-- demo-003 (puntaje: 12 - Riesgo Severo)
('demo-003', 1, 3),
('demo-003', 2, 6),
('demo-003', 3, 9),
('demo-003', 4, 12),
('demo-003', 5, 14),
('demo-003', 6, 17),
('demo-003', 7, 21);
