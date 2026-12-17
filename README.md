# Registro Pedagógico y Centralizador Académico (Laravel)

Aplicación web responsiva para gestión académica institucional por cursos tipo "hojas/pestañas", con cálculo determinista en servidor (sin macros ni aritmética delegada a IA) y arquitectura lista para conectar en una segunda etapa un motor de **3 Agentes de IA**: *Agente Analista*, *Agente Planificador* y *Agente Didáctico*.

---

## 1. Estructura Implementada

### Base de datos, Migraciones y Modelos Eloquent
- `users` (`username`, `role`, `especialidad`, `activo`)
- `cursos` (`codigo`, `nombre`, `paralelo`, `nivel`, `gestion`, `turno`, `nota_aprobacion`, `nota_maxima`, `umbral_asistencia_minima`)
- `periodos` (`curso_id`, `codigo`, `nombre`, `orden`, `peso_porcentual`, `fecha_inicio`, `fecha_fin`)
- `materias` (`curso_id`, `codigo`, `nombre`, `area`, `docente_id`, `docente_nombre`, `horas_semanales`)
- `estudiantes` (`curso_id`, `numero_lista`, `codigo_rude`, `apellidos`, `nombres`, `documento_identidad`, `genero`, `estado`)
- `asistencias` (`curso_id`, `estudiante_id`, `periodo_id`, `fecha`, `estado`: `presente|falta|atraso|licencia`)
- `evaluaciones` (`curso_id`, `materia_id`, `periodo_id`, `titulo`, `criterio`, `puntaje_maximo`, `peso_porcentual`)
- `calificaciones` (`evaluacion_id`, `estudiante_id`, `nota`, `observacion`)

### Servicios de Cálculo Determinista (`app/Services/Academico/`)
- `AsistenciaCalculatorService`: Genera matrices mensuales por día y estudiante, totaliza `P/F/A/L`, calcula porcentaje de asistencia y detecta riesgo de ausentismo.
- `CalificacionCalculatorService`: Normaliza cada evaluación según su `puntaje_maximo` y calcula el promedio ponderado por `peso_porcentual` dentro de cada materia/periodo.
- `CentralizadorService`: Consolida todas las materias del curso, promedio general, porcentaje de asistencia, situación (`Aprobado`, `En riesgo`, `Reprobado`), **Top 5 mejores promedios** y alertas tempranas.

### Preparación para Agentes de IA (`app/Services/Agentes/` & `app/Http/Controllers/Api/`)
- `AgenteAnalistaService` -> `GET /api/v1/cursos/{curso}/agentes/analista`
- `AgentePlanificadorService` -> `GET /api/v1/cursos/{curso}/agentes/planificador`
- `AgenteDidacticoService` -> `GET /api/v1/cursos/{curso}/agentes/didactico`
- Consolidado completo -> `GET /api/v1/cursos/{curso}/consolidado`

### Hojas / Pestañas por Curso (`resources/views/cursos/hojas/`)
1. **Hoja 1 — Curso y Nómina:** Configuración del curso, periodos, materias y nómina de estudiantes.
2. **Hoja 2 — Asistencia Mensual:** Matriz diaria por mes y toma rápida de asistencia con recálculo automático.
3. **Hoja 3 — Notas por Materia:** Creación de evaluaciones/criterios y carga masiva de calificaciones.
4. **Hoja 4 — Centralizador General:** Consolidado completo, Top 5, alertas tempranas e impresión limpia.
5. **Hoja 5 — Agentes IA (Etapa 2):** Vista de inspección de payloads JSON listos para conectar los 3 agentes.

---

## 2. Guía Rápida de Ejecución Local

### Opción A: SQLite (Listo para probar al instante)
El proyecto ya incluye configuración SQLite en `.env` y la base migrada con datos de ejemplo.

```bash
cd C:\Users\HP\.gemini\antigravity\scratch\registro-pedagogico-centralizador

# (Opcional) Reiniciar base de datos y cargar datos demo
php artisan migrate:fresh --seed

# Ejecutar pruebas automatizadas
php artisan test

# Iniciar servidor local
php artisan serve
```

Abrir en el navegador: `http://127.0.0.1:8000`

### Opción B: MySQL / MariaDB
En el archivo `.env`, actualizar las credenciales de base de datos:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=registro_pedagogico
DB_USERNAME=root
DB_PASSWORD=
```

Luego ejecutar:

```bash
php artisan migrate --seed
php artisan serve
```

### Credenciales de Prueba
- **Docente:** `docente@colegio.edu` (o usuario `docente`) / contraseña: `password`
- **Dirección:** `director@colegio.edu` (o usuario `director`) / contraseña: `password`

### Seguridad de Endpoints JSON en Producción
En producción, define `AGENT_API_KEY=tu_clave_secreta` en `.env` y envía el encabezado `X-Agent-Key: tu_clave_secreta` desde el microservicio/orquestador de agentes IA (en entorno `local` o con sesión iniciada funciona directamente).
