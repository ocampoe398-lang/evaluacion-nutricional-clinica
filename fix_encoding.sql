-- Correr en Hostinger si las tildes se ven raras
-- Convierte la base y todas las tablas a utf8mb4

ALTER DATABASE nutricion
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

ALTER TABLE usuarios_admin  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE formularios     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE preguntas       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE opciones        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE encuestados     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE respuestas      CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
