# local_openaichat

Plugin local para Moodle 4.5+ que agrega un widget flotante de chat dentro de cursos y actividades. El plugin usa la API de OpenAI para responder preguntas, guarda el historial por usuario y curso, registra consumo de tokens y costo estimado, y expone reportes administrativos básicos.

Este README describe el comportamiento real del código actual, no una intención futura. En la versión presente el flujo activo es **chat directo con OpenAI**, sin recuperación semántica de materiales del curso, aunque el repositorio conserva clases y tablas preparadas para indexación/RAG.

## Estado actual del plugin

- Componente Moodle: `local_openaichat`
- Versión actual: `2026061001`
- Release: `0.1.0`
- Madurez: `MATURITY_ALPHA`
- Requiere Moodle `4.5` o superior
- Requiere PHP `8.2` o superior
- Requiere una API key válida de OpenAI

## Qué hace hoy

- Inyecta un botón flotante `AI` en páginas de curso y módulos.
- Muestra un panel de chat con historial reciente del usuario en ese curso.
- Envía preguntas al modelo configurado en OpenAI.
- Añade al prompt contexto básico de Moodle:
  - nombre del usuario
  - roles en el curso
  - nombre e id del curso
  - categoría del curso
  - últimos mensajes de la conversación
- Guarda la conversación en base de datos.
- Registra auditoría mínima por pregunta:
  - pregunta
  - respuesta
  - tokens prompt/completion/total
  - costo estimado
  - estado de la solicitud
- Limita frecuencia de uso por minuto y por día.
- Bloquea algunos patrones simples de prompt injection.

## Qué no hace hoy

- No consulta materiales del curso mediante RAG durante el chat.
- No indexa contenido del curso en ejecución normal.
- No usa el archivo `ajax.php` como endpoint principal; el frontend usa servicios AJAX externos de Moodle.
- No tiene exportación o borrado completo de privacidad implementado, aunque sí declara metadatos.

## Arquitectura funcional

## Flujo principal de extremo a extremo

1. Moodle dispara el hook `before_footer_html_generation`.
2. `\local_openaichat\hook_callbacks::before_footer_html_generation()` verifica:
   - usuario autenticado
   - que no sea invitado
   - que la página pertenezca a un curso o módulo
   - que el widget esté habilitado
   - que el usuario tenga `local/openaichat:use`
3. Si todo pasa, renderiza la plantilla Mustache `chat_widget.mustache` e inicializa el AMD `local_openaichat/chat_widget`.
4. El JS carga historial con `local_openaichat_get_history`.
5. Cuando el usuario envía un mensaje, el JS llama `local_openaichat_send_message`.
6. `\local_openaichat\external\send_message` valida parámetros, `sesskey`, contexto y capacidad.
7. `\local_openaichat\services\chat_service`:
   - limpia el texto
   - valida longitud
   - aplica rate limiting
   - aplica prompt guard si está activado
   - crea o reutiliza la conversación
   - guarda el mensaje del usuario
   - construye el prompt con contexto Moodle e historial
   - llama a OpenAI
   - guarda la respuesta del asistente
   - registra métricas y costo
8. El frontend pinta la respuesta y la deja en el historial del curso para ese usuario.

## Flujo de respuesta del asistente

La clase `chat_service` construye dos mensajes de sistema importantes:

- Uno fija el comportamiento del asistente:
  - responder siempre en español
  - tono pedagógico
  - no afirmar que leyó materiales del curso
  - pedir al usuario que pegue fragmentos concretos si pregunta por contenido no presente en la conversación
  - no inventar información privada o académica
  - no resolver evaluaciones calificadas directamente
- Otro inyecta contexto disponible de Moodle:
  - usuario
  - roles
  - curso
  - categoría

Después agrega hasta 10 mensajes recientes de la conversación y los envía a OpenAI usando `chat/completions`.

## Instalación

## Instalación del plugin

1. Copiar el directorio en:

```text
local/openaichat
```

2. Desde la raíz de Moodle ejecutar la actualización:

```bash
php admin/cli/upgrade.php
```

3. También puede completarse entrando al panel de administración del sitio para que Moodle detecte e instale el plugin.

## Configuración inicial

Ir a:

```text
Administración del sitio > Plugins > Plugins locales > Chat OpenAI
```

Configurar como mínimo:

- `Clave API de OpenAI`
- `Modelo de chat`
- `Tokens máximos de respuesta`
- `Temperatura`
- `Mensajes por minuto`
- `Mensajes por día`
- `Habilitar widget en cursos`
- `Habilitar protección contra prompt injection`

Valores por defecto en código:

- `chatmodel`: `gpt-4o-mini`
- `maxtokens`: `700`
- `temperature`: `0.2`
- `ratelimitperminute`: `6`
- `ratelimitperday`: `120`
- `enablewidget`: `1`
- `enablepromptguard`: `1`

## Puesta en funcionamiento

Para que el plugin quede operativo:

1. Instalarlo y ejecutar el upgrade de Moodle.
2. Cargar la API key.
3. Verificar que el rol del usuario tenga `local/openaichat:use`.
4. Entrar a una página real de curso o actividad.
5. Confirmar que aparezca el botón flotante `AI`.
6. Enviar un mensaje de prueba.
7. Revisar si se guardan registros en reportes administrativos.

Si se cambian archivos AMD, hooks, plantillas o strings, conviene purgar cachés de Moodle:

```bash
php admin/cli/purge_caches.php
```

## Permisos y acceso

Las capacidades definidas son:

- `local/openaichat:use`
  - contexto de curso
  - permitido por defecto a `student`, `teacher`, `editingteacher` y `manager`
- `local/openaichat:manage`
  - contexto de sistema
  - pensado para administración del plugin
- `local/openaichat:viewreports`
  - contexto de sistema
  - permite ver reportes

El widget solo aparece si el usuario tiene `local/openaichat:use` en el contexto del curso actual.

## Componentes principales

## 1. Hooks y puntos de entrada

### `db/hooks.php`

Registra el hook:

- `\core\hook\output\before_footer_html_generation`

### `classes/hook_callbacks.php`

Clase principal para inyectar el widget. Es el punto de entrada visual del plugin.

Responsabilidades:

- detectar si la página es de curso o módulo
- validar login y capacidad
- comprobar si el widget está habilitado
- inyectar la plantilla HTML
- inicializar el módulo AMD del frontend

### `lib.php`

Mantiene la función `local_openaichat_get_page_course_context()` como helper de compatibilidad para callbacks antiguos o cachés heredadas.

## 2. Interfaz de usuario

### `templates/chat_widget.mustache`

Define la estructura del widget:

- botón flotante `AI`
- encabezado del panel
- listado de mensajes
- indicador de escritura
- textarea
- botón de envío
- botón para limpiar historial

### `styles.css`

Define la apariencia visual del widget flotante, el panel, mensajes del usuario, mensajes del asistente y adaptación responsiva.

### `classes/output/chat_widget.php`

Renderable/templatable que prepara el contexto de la plantilla:

- `courseid`
- estado abierto/cerrado
- textos de interfaz

## 3. Frontend AMD

### `amd/src/chat_widget.js`

Controlador principal del widget.

Responsabilidades:

- abrir/cerrar panel
- persistir estado abierto/cerrado con preferencia de usuario
- cargar historial
- enviar mensajes
- limpiar historial
- manejar Enter para envío
- mostrar indicador de escritura

Servicios AJAX que consume:

- `local_openaichat_toggle_widget_state`
- `local_openaichat_get_history`
- `local_openaichat_clear_history`
- `local_openaichat_send_message`

### `amd/src/message_list.js`

Renderiza y limpia mensajes en el contenedor del chat.

### `amd/src/markdown_renderer.js`

Renderer muy simple del texto del asistente.

Soporta:

- escape HTML
- inline code con backticks
- negritas con `**texto**`
- bloques de código delimitados por triple backtick

No es un parser Markdown completo.

### `amd/src/admin_reports.js`

Actualmente es un módulo vacío. No participa en el flujo principal.

## 4. API externa de Moodle

Los servicios se registran en `db/services.php` y todos son AJAX-enabled.

### `classes/external/send_message.php`

Servicio central del chat.

Valida:

- `courseid`
- `message`
- `sesskey`
- contexto de curso
- capacidad `local/openaichat:use`

Delega la lógica de negocio a `chat_service`.

### `classes/external/get_history.php`

Devuelve los últimos mensajes de la conversación del usuario en el curso.

### `classes/external/clear_history.php`

Borra la conversación del usuario en el curso actual.

### `classes/external/toggle_widget_state.php`

Guarda la preferencia `local_openaichat_widget_open`.

### `classes/external/admin_report_usage.php`

Devuelve resumen de uso:

- usuarios activos
- cantidad de preguntas

### `classes/external/admin_report_cost.php`

Devuelve:

- total de tokens
- costo estimado acumulado

### `classes/external/admin_report_quality.php`

Devuelve conteos por estado:

- `unanswered`
- `lowconfidence`
- `failed`

Nota importante: en el flujo activo actual `chat_service` registra `status = ok` o `status = failed`. Los estados `unanswered` y `lowconfidence` existen en la estructura, pero hoy no se generan en tiempo de ejecución normal.

## 5. Servicios de dominio

### `classes/services/chat_service.php`

Es la clase más importante del plugin.

Responsabilidades:

- sanitizar el mensaje del usuario
- validar longitud máxima de 4000 caracteres
- aplicar rate limit
- aplicar prompt guard
- crear o recuperar conversación
- persistir mensajes
- construir el prompt con contexto Moodle
- consumir OpenAI
- estimar costo
- registrar logs

Comportamiento relevante:

- usa fallback si OpenAI falla
- responde siempre en español por instrucción del sistema
- no usa `rag_service` en el flujo actual
- siempre retorna `confidence = 0`

### `classes/services/config_service.php`

Encapsula acceso tipado a configuración del plugin.

También administra estado operativo en `local_openaichat_config_state`, especialmente:

- `pgvector_available`
- `last_reindex`

Punto crítico:

- `indexing_enabled()` devuelve `false` de forma fija

Eso desactiva la indexación y hace que el RAG quede fuera del flujo activo.

### `classes/services/rate_limit_service.php`

Aplica límites por usuario y curso:

- por minuto
- por día

Usa caché Moodle, no base de datos.

### `classes/services/prompt_guard_service.php`

Bloquea expresiones típicas de prompt injection, por ejemplo:

- ignorar instrucciones previas
- revelar system prompt
- actuar como administrador
- exponer datos privados
- mostrar API keys

Es una defensa heurística, no una política exhaustiva.

### `classes/services/cost_estimator_service.php`

Calcula costo estimado según tokens de entrada y salida.

Actualmente solo tiene tarifa explícita para `gpt-4o-mini`; si se configura otro modelo, reutiliza esa tarifa como fallback.

### `classes/api/openai_client.php`

Wrapper HTTP de bajo nivel para OpenAI.

Responsabilidades:

- leer API key desde configuración
- invocar `/v1/chat/completions`
- invocar `/v1/embeddings`
- validar HTTP status
- lanzar excepciones Moodle cuando falla la llamada

Usa `\curl` de Moodle y no SDK externo.

## 6. Repositorios

### `classes/repositories/conversation_repository.php`

Gestiona:

- creación o recuperación de conversación por usuario y curso
- inserción de mensajes
- lectura de mensajes recientes
- borrado del historial de un usuario en un curso

Modelo actual:

- una conversación por usuario y curso

### `classes/repositories/log_repository.php`

Gestiona la tabla de auditoría y agrega datos para reportes.

### `classes/repositories/document_repository.php`

Gestiona chunks indexados y búsqueda semántica por vector.

Está preparado para RAG, pero hoy queda inactivo porque la indexación está deshabilitada.

### `classes/repositories/queue_repository.php`

Gestiona la cola de reindexación:

- encolar
- recuperar pendientes
- marcar `done`
- reintentar o marcar `failed`

## 7. Reportes administrativos

### `index.php`

Genera un reporte nativo de Moodle accesible desde:

```text
Administración del sitio > Reportes > Reportes del chat OpenAI
```

Muestra:

- usuarios activos
- preguntas
- fallos
- totales por curso
- tokens
- costo estimado

## 8. Persistencia y tablas

Las tablas se definen en `db/install.xml`.

### `local_openaichat_conversations`

Cabecera de conversación por usuario y curso.

### `local_openaichat_messages`

Mensajes del usuario y del asistente.

### `local_openaichat_logs`

Auditoría de solicitudes:

- pregunta
- respuesta
- tokens
- costo
- estado
- fecha

### `local_openaichat_documents`

Chunks de contenido indexado y embeddings para búsqueda semántica.

Tabla preparada pero no usada en el flujo activo actual.

### `local_openaichat_index_queue`

Cola de trabajos de indexación.

### `local_openaichat_config_state`

Estado operativo detectado en instalación o runtime.

## Indexación y RAG: estado real

El plugin conserva una implementación casi completa de indexación y recuperación semántica:

- `content_extractor_service`
- `indexing_service`
- `rag_service`
- `course_module_observer`
- tarea programada `reindex_course_content`
- tablas `documents` e `index_queue`

## Qué indexaría si se activara

`content_extractor_service` sabe extraer texto de estos módulos:

- `page`
- `book`
- `label`
- `resource`
- `url`
- `forum`
- `glossary`

Luego `indexing_service`:

- limpia HTML
- trocea texto en chunks
- genera embeddings
- guarda vectores en `local_openaichat_documents`

## Por qué no está activo

Porque `config_service::indexing_enabled()` retorna `false` siempre.

Consecuencias:

- `rag_service::retrieve()` sale inmediatamente en modo deshabilitado
- el observer no encola cambios de módulos
- la tarea programada no procesa reindexación
- `chat_service` además ya fue escrito para declarar explícitamente que no hay RAG disponible en esta configuración

## Requisito técnico adicional si se quisiera reactivar

La parte vectorial está pensada para PostgreSQL con extensión `pgvector`.

Durante instalación o refresh:

- si la BD no es PostgreSQL, `pgvector_available = 0`
- si existe `pg_extension vector`, la columna `embedding` se convierte a `vector(1536)`
- se intenta crear índice `hnsw`, y si falla se usa `ivfflat`

## Privacidad

### `classes/privacy/provider.php`

Declara metadatos para:

- logs
- conversaciones
- mensajes

Limitación actual:

- `export_user_data()`
- `delete_data_for_all_users_in_context()`
- `delete_data_for_user()`

están vacíos. Es decir, la integración de privacidad está incompleta.

## Caché

### `db/caches.php`

Define la caché `ratelimit`:

- modo `application`
- TTL de `DAYSECS + HOURSECS`

Se usa para controlar cuota por minuto y por día.

## Pruebas incluidas

### PHPUnit

- `tests/phpunit/indexing_service_test.php`
  - valida chunking de texto
- `tests/phpunit/prompt_guard_service_test.php`
  - valida bloqueo de patrones peligrosos

### Behat

- `tests/behat/chat_widget.feature`
  - valida que un estudiante vea el botón `AI` en la página del curso

## Archivos que conviene conocer primero

Si alguien va a mantener el plugin, el orden recomendado de lectura es:

1. `classes/hook_callbacks.php`
2. `amd/src/chat_widget.js`
3. `classes/external/send_message.php`
4. `classes/services/chat_service.php`
5. `classes/api/openai_client.php`
6. `classes/repositories/conversation_repository.php`
7. `classes/repositories/log_repository.php`
8. `settings.php`
9. `db/install.xml`

## Problemas y limitaciones actuales

- El README histórico y `docs/sequence-diagrams.md` pueden inducir a pensar que el chat usa RAG. En el código actual no es así.
- Existen strings para configuración de embeddings/indexación, pero `settings.php` no expone esos ajustes al administrador.
- `admin_report_quality` contempla estados que hoy no se generan realmente.
- `admin_reports.js` no hace nada.
- `ajax.php` solo existe como compatibilidad y lanza excepción.
- La parte de privacidad no está terminada.
- El costo estimado solo tiene precios explícitos para `gpt-4o-mini`.
- El plugin está marcado como `MATURITY_ALPHA`.

## Resumen técnico corto

`local_openaichat` hoy es un chat contextual simple para Moodle, con persistencia de conversación, auditoría y controles básicos de seguridad. Su arquitectura ya incluye la base para evolucionar a RAG con `pgvector`, pero esa parte está explícitamente desactivada en la implementación actual.
