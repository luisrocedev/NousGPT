# Paso 4 · Actividad y entrega

**DNI:** 53945291X  
**Curso:** DAM2 - Acceso a datos  
**Lección:** `dam2526/Segundo/Acceso a datos/301-Actividades final de unidad - Segundo trimestre/003-JOCARSA - Chat - ChatGPT personalizado con usuarios`

## 1) Proyecto desarrollado

He desarrollado el proyecto **NousGPT**, una ampliación integral del chat trabajado en clase, manteniendo la temática base (chat GPT personalizado con almacenamiento de usuarios, conversaciones y mensajes).

La solución se ha implementado en:

- `003-Chat académico personalizado con usuarios/chat_academico_pro/`

## 2) Modificaciones estéticas y visuales (pilar 1)

Se han realizado mejoras visuales notables respecto al ejemplo base:

- Interfaz de doble vista: autenticación + panel de chat.
- Diseño minimalista estilo Notion con tonos neutros y jerarquía visual limpia.
- Layout en dos columnas (sidebar + área de conversación).
- Sistema de estilos coherente con:
  - paleta neutra clara,
  - botones diferenciados por acción (primaria/secundaria/peligro),
  - burbujas de mensaje por rol (`user` / `assistant`),
  - feedback visual con `toast`,
  - selector de modelo integrado en cabecera.
- Mejora de usabilidad: scroll interno en mensajes para evitar scroll global de página cuando hay respuestas largas.
- Adaptación responsive para pantallas medianas y móviles.

## 3) Modificaciones funcionales y de base de datos (pilar 2)

Se han implementado cambios de mucho calado funcional:

### 3.1 Gestión de usuarios

- Registro de cuentas con validación.
- Inicio/cierre de sesión con `PHP Session`.
- Contraseñas almacenadas con `password_hash` y verificación con `password_verify`.

### 3.2 Gestión de conversaciones

- Cada usuario tiene su propio listado de conversaciones.
- Crear conversación con `system_prompt` personalizado.
- Renombrar conversación.
- Eliminar conversación con borrado en cascada de mensajes.

### 3.3 Motor de mensajes

- Persistencia de preguntas y respuestas en MySQL.
- Separación por roles (`user`, `assistant`, `system`).
- Carga del historial completo de cada conversación.
- Inserción transaccional de mensaje usuario + respuesta asistente.

### 3.4 Asistente personalizado

- Integración real con Ollama local (`/api/chat`) como proveedor principal.
- Selector de modelo desde la interfaz (por ejemplo `qwen2.5-coder:7b`, `gemma3:4b`, etc.).
- Persistencia del modelo seleccionado en sesión de usuario.
- Fallback opcional a OpenAI (si existe `OPENAI_API_KEY`).
- Fallback local inteligente para no depender de internet ni API externa.
- Contexto conversacional (historial reciente) en la generación de respuesta.

### 3.5 Flujo de envío de mensajes

- Envío con tecla `Enter` para rapidez.
- `Shift+Enter` conserva el salto de línea en el textarea.
- Estado de envío en interfaz para evitar dobles envíos accidentales.
- Respuesta del asistente mostrada inmediatamente en la conversación activa.

## 4) Modelo de datos implementado

Se ha creado una base de datos más robusta que en el ejercicio de clase:

- Tabla `usuarios`
  - datos de cuenta y metadatos de sesión.
- Tabla `conversaciones`
  - relación con usuario, título, prompt del asistente y trazabilidad temporal.
- Tabla `mensajes`
  - relación con conversación, rol del mensaje, contenido y timestamp.

Incluye:

- claves foráneas,
- `ON DELETE CASCADE`,
- índices para rendimiento por usuario y por conversación.

## 5) Archivos principales de entrega

- `chat_academico_pro/index.php`
- `chat_academico_pro/assets/styles.css`
- `chat_academico_pro/assets/app.js`
- `chat_academico_pro/api/auth.php`
- `chat_academico_pro/api/conversations.php`
- `chat_academico_pro/api/messages.php`
- `chat_academico_pro/api/models.php`
- `chat_academico_pro/lib/assistant.php`
- `chat_academico_pro/db/schema.sql`
- `chat_academico_pro/README.md`

## 6) Pruebas realizadas

- Alta de usuario: ✅
- Login/logout: ✅
- Creación de conversación: ✅
- Renombrado de conversación: ✅
- Eliminación de conversación: ✅
- Envío de mensaje y respuesta asistente: ✅
- Persistencia de historial por usuario: ✅
- Cambio de modelo IA desde interfaz: ✅
- Persistencia de modelo IA en sesión: ✅
- Envío con Enter y control de salto de línea: ✅
- Scroll interno de mensajes con respuestas largas: ✅

## 7) Conclusión

El proyecto final cumple con la temática exigida en la actividad y amplía significativamente el alcance del ejercicio base, especialmente en:

- calidad visual,
- arquitectura funcional,
- modelado de datos,
- y robustez del flujo de usuario.

**Estado final:** ✅ Completado y preparado para evaluación.
