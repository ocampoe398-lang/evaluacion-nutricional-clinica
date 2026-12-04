# Evaluación Nutricional Clínica

Sistema web en arquitectura **MVC (PHP, MySQL, JavaScript y Chart.js)** desarrollado para la **Cátedra de Nutrición (Carrera de Enfermería)**, orientado al relevamiento digital de hábitos nutricionales, clasificación automática de riesgo y análisis estadístico desde un panel docente.

## Funcionalidades principales

- **Encuesta pública guiada paso a paso:** selección de formulario, carga de datos básicos (edad y carrera), barra de progreso y devolución inmediata de recomendación al finalizar.
- **Panel Docente autenticado:** acceso restringido por login con gestión de sesiones.
- **Dashboard analítico en Chart.js:**
  - Tarjetas resumen de clasificación de riesgo (*Sin Riesgo, Riesgo Leve, Riesgo Moderado, Riesgo Severo*).
  - Gráfico de dona de distribución de riesgo nutricional.
  - Gráfico de barras comparativo por carrera.
  - Análisis detallado por pregunta y tabla de respuestas por persona.
- **Filtros combinados:** filtrado dinámico por formulario, rango de edad, carrera, fechas y pregunta específica.
- **Gestión dinámica (CRUD):** administración completa de formularios, enunciados y opciones de respuesta ponderadas.

## Stack tecnológico

- **Backend:** PHP (arquitectura MVC)
- **Base de datos:** MySQL (`utf8mb4`)
- **Frontend:** HTML5, CSS3, JavaScript (ES6+), Chart.js 4

## Estructura del proyecto

```text
evaluacion-nutricional-clinica/
├── index.html                   # Encuesta pública paso a paso
├── config.example.php           # Plantilla de conexión a MySQL (copiar a config.php)
├── nutricion.sql                # Esquema relacional y datos de ejemplo
├── migracion_formularios.sql    # Migración para soporte multi-formulario
├── fix_encoding.sql             # Normalización de codificación UTF-8
├── controlador/                 # Endpoints PHP (app, dashboard, filtros, formularios, login, admin)
├── modelo/                      # Lógica de datos y cliente JS de la encuesta
└── vista/                       # Login, Dashboard docente, estilos y multimedia
```

## Instalación local (XAMPP / Apache + MySQL)

1. Copiá el proyecto dentro de `htdocs/evaluacion-nutricional-clinica`.
2. Creá la base de datos importando `nutricion.sql` en phpMyAdmin o MySQL (y luego `migracion_formularios.sql` si corresponde).
3. Duplicá `config.example.php` como `config.php` y ajustá tus credenciales locales de MySQL.
4. Para crear un usuario administrador docente, generá un hash `password_hash('tu_clave', PASSWORD_BCRYPT)` en PHP y actualizá la tabla `usuarios_admin`.
5. Abrí `http://localhost/evaluacion-nutricional-clinica/` en tu navegador.

---

Desarrollado por **Emanuel Zacarías Ocampo** · [Portafolio](https://ocampoe398-lang.github.io) · [LinkedIn](https://www.linkedin.com/in/emanuel-ocampo-56b401230)
