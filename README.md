# NousGPT

Proyecto de extensión del chat de clase para DAM2 (Acceso a datos), con mejoras visuales y funcionales de alto calado.

## Funcionalidades principales

- Registro e inicio de sesión de usuarios.
- Gestión de conversaciones por usuario (crear, renombrar, eliminar).
- Selector de modelo Ollama desde interfaz (sin tocar código), con persistencia en sesión.
- Persistencia completa de mensajes (`user` y `assistant`) en MySQL.
- Asistente personalizado para Acceso a datos:
  - Modo IA real con Ollama local (`/api/chat`) y contexto de conversación.
  - Fallback a OpenAI si existe `OPENAI_API_KEY`.
  - Fallback local inteligente si no hay proveedor IA disponible.
- Interfaz visual minimalista estilo Notion (tonos neutros y diseño limpio).
- Envío rápido de mensajes con `Enter` (`Shift+Enter` para salto de línea).
- Scroll interno del área de mensajes para mantener el chat fijo en pantalla.

## Estructura

- `index.php`: interfaz principal.
- `assets/styles.css`: estilos visuales.
- `assets/app.js`: lógica cliente (SPA ligera).
- `api/auth.php`: registro/login/logout/sesión.
- `api/conversations.php`: CRUD de conversaciones.
- `api/messages.php`: carga y envío de mensajes.
- `api/models.php`: listado y guardado del modelo IA seleccionado.
- `lib/assistant.php`: motor de respuesta del asistente.
- `db/schema.sql`: script SQL de creación de base de datos.

## Requisitos

- MAMP con MySQL activo.
- PHP 8+ con extensiones `pdo_mysql` y `curl`.

## Instalación rápida

1. Crear base de datos y tablas:

   ```sql
   SOURCE /ruta/a/chat_academico_pro/db/schema.sql;
   ```

2. Ajustar credenciales de conexión en `config.php` si fuera necesario.

3. Abrir en navegador:
   - `http://localhost/dam2526/Segundo/Acceso%20a%20datos/301-Actividades%20final%20de%20unidad%20-%20Segundo%20trimestre/003-Chat%20acad%C3%A9mico%20personalizado%20con%20usuarios/chat_academico_pro/index.php`

## Variable opcional (IA real)

Por defecto el proyecto intenta usar Ollama local. Asegúrate de tenerlo activo:

- Iniciar servidor Ollama (si no está ya): `ollama serve`
- Descargar modelo (ejemplo recomendado): `ollama pull qwen2.5-coder:7b`
- El modelo se configura en `config.php` con `OLLAMA_MODEL`.

Si quieres usar OpenAI como alternativa cuando Ollama no esté disponible:

- Definir en entorno de PHP: `OPENAI_API_KEY=tu_clave`

Si no hay Ollama ni OpenAI, el sistema sigue funcionando con respuestas locales.
