<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Spanish strings for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Chat OpenAI';
$string['openaichat:use'] = 'Usar el chat OpenAI';
$string['openaichat:manage'] = 'Administrar el chat OpenAI';
$string['openaichat:viewreports'] = 'Ver reportes del chat OpenAI';
$string['setting:apikey'] = 'Clave API de OpenAI';
$string['setting:apikey_desc'] = 'Moodle la almacena como configuración protegida. Rótala con regularidad.';
$string['setting:chatmodel'] = 'Modelo de chat';
$string['setting:embeddingmodel'] = 'Modelo de embeddings';
$string['setting:maxtokens'] = 'Tokens máximos de respuesta';
$string['setting:temperature'] = 'Temperatura';
$string['setting:topk'] = 'Top K fragmentos';
$string['setting:similaritythreshold'] = 'Umbral de similitud';
$string['setting:maxcontextchars'] = 'Tamaño máximo del contexto';
$string['setting:ratelimitperminute'] = 'Mensajes por minuto';
$string['setting:ratelimitperday'] = 'Mensajes por día';
$string['setting:enablewidget'] = 'Habilitar widget en cursos';
$string['setting:enableindexing'] = 'Habilitar indexación de contenido';
$string['setting:enablepromptguard'] = 'Habilitar protección contra prompt injection';
$string['setting:chunkchars'] = 'Tamaño del fragmento en caracteres';
$string['setting:chunkoverlap'] = 'Solapamiento de fragmentos en caracteres';
$string['chat:title'] = 'Asistente del curso';
$string['chat:placeholder'] = 'Pregunta sobre este curso...';
$string['chat:typing'] = 'El asistente está escribiendo...';
$string['chat:error'] = 'El asistente no pudo responder ahora. Inténtalo de nuevo.';
$string['close'] = 'Cerrar';
$string['send'] = 'Enviar';
$string['clearhistory'] = 'Limpiar historial';
$string['historycleared'] = 'Historial borrado.';
$string['close'] = 'Cerrar';
$string['reports'] = 'Reportes del chat OpenAI';
$string['report:activeusers'] = 'Usuarios activos';
$string['report:questions'] = 'Preguntas';
$string['report:tokens'] = 'Tokens';
$string['report:cost'] = 'Costo estimado';
$string['report:unanswered'] = 'Preguntas sin respuesta';
$string['report:failed'] = 'Solicitudes fallidas';
$string['task:reindex'] = 'Reindexar contenido de cursos para OpenAI chat';
$string['missingapikey'] = 'La clave API de OpenAI no está configurada.';
$string['openaierror'] = 'La solicitud a OpenAI falló.';
$string['promptblocked'] = 'Esta solicitud parece intentar saltarse las reglas del asistente.';
$string['ratelimited'] = 'Alcanzaste el límite de uso del chat. Espera antes de intentarlo de nuevo.';
$string['invalidmessage'] = 'El mensaje está vacío o es demasiado largo.';
$string['useexternalservices'] = 'Usa los servicios AJAX externos de Moodle para este plugin.';
$string['privacy:metadata:documents'] = 'Fragmentos de contenido del curso indexados para recuperación.';
$string['privacy:metadata:logs'] = 'Preguntas, respuestas, tokens y costo estimado del chat.';
$string['privacy:metadata:conversations'] = 'Conversaciones de chat por usuario y curso.';
$string['privacy:metadata:messages'] = 'Mensajes enviados por usuarios y por el asistente.';
$string['privacy:metadata:userid'] = 'ID del usuario.';
$string['privacy:metadata:courseid'] = 'ID del curso.';
$string['privacy:metadata:question'] = 'Pregunta realizada por el usuario.';
$string['privacy:metadata:answer'] = 'Respuesta del asistente.';
$string['privacy:metadata:message'] = 'Mensaje de la conversación.';
