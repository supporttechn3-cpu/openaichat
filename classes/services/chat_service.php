<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

use local_openaichat\api\openai_client;
use local_openaichat\repositories\conversation_repository;
use local_openaichat\repositories\log_repository;

/**
 * Orchestrates chat requests.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chat_service {
    private const FALLBACK = 'No pude generar una respuesta en este momento. Inténtalo de nuevo en unos segundos.';

    /** @var config_service */
    private $config;
    /** @var openai_client */
    private $client;
    /** @var conversation_repository */
    private $conversations;
    /** @var log_repository */
    private $logs;

    public function __construct(?config_service $config = null, ?openai_client $client = null, ?conversation_repository $conversations = null, ?log_repository $logs = null) {
        $this->config = $config ?? new config_service();
        $this->client = $client ?? new openai_client($this->config);
        $this->conversations = $conversations ?? new conversation_repository();
        $this->logs = $logs ?? new log_repository();
    }

    public function send(int $userid, int $courseid, string $question): array {
        $question = trim(clean_param($question, PARAM_TEXT));
        if ($question === '' || \core_text::strlen($question) > 4000) {
            throw new \moodle_exception('invalidmessage', 'local_openaichat');
        }

        (new rate_limit_service($this->config))->assert_allowed($userid, $courseid);
        if ($this->config->prompt_guard_enabled()) {
            (new prompt_guard_service())->assert_allowed($question);
        }

        $conversationid = $this->conversations->get_or_create($userid, $courseid, $question);
        $this->conversations->add_message($conversationid, $userid, 'user', $question);

        try {
            $messages = $this->build_messages($courseid, $userid, $conversationid);
            $response = $this->client->chat($messages);
            $answer = $response['choices'][0]['message']['content'] ?? self::FALLBACK;
            $usage = $response['usage'] ?? [];
            $prompttokens = (int)($usage['prompt_tokens'] ?? 0);
            $completiontokens = (int)($usage['completion_tokens'] ?? 0);
            $totaltokens = (int)($usage['total_tokens'] ?? ($prompttokens + $completiontokens));
            $cost = (new cost_estimator_service())->estimate($this->config->chat_model(), $prompttokens, $completiontokens);
            $status = 'ok';
        } catch (\Throwable $e) {
            $answer = self::FALLBACK;
            $prompttokens = 0;
            $completiontokens = 0;
            $totaltokens = 0;
            $cost = 0.0;
            $status = 'failed';
        }

        $this->conversations->add_message($conversationid, null, 'assistant', $answer, $completiontokens, ['status' => $status]);
        $this->logs->log((object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'question' => $question,
            'answer' => $answer,
            'tokens_prompt' => $prompttokens,
            'tokens_completion' => $completiontokens,
            'total_tokens' => $totaltokens,
            'estimated_cost' => $cost,
            'confidence' => 0,
            'status' => $status,
        ]);

        return ['answer' => $answer, 'conversationid' => $conversationid, 'confidence' => 0, 'status' => $status];
    }

    private function build_messages(int $courseid, int $userid, int $conversationid): array {
        global $DB;

        $course = get_course($courseid);
        $category = $DB->get_field('course_categories', 'name', ['id' => $course->category]) ?: '';
        $user = \core_user::get_user($userid, 'id, firstname, lastname');
        $roles = get_user_roles(\context_course::instance($courseid), $userid, true);
        $rolenames = array_map(static function($role): string {
            return role_get_name($role);
        }, $roles);

        $system = "Eres un asistente academico integrado en Moodle.\n\n" .
            "Responde siempre en espanol, con tono amable, claro y pedagogico.\n\n" .
            "No hay RAG ni materiales indexados disponibles en esta configuracion. No afirmes que leiste archivos, actividades, tareas, foros o recursos del curso si el usuario no los pego explicitamente en la conversacion.\n\n" .
            "Puedes saludar, explicar en que puedes ayudar, orientar al estudiante o docente, explicar conceptos generales, ayudar a redactar preguntas de estudio y guiar paso a paso.\n\n" .
            "Si el usuario pregunta por contenido especifico del curso que no esta en la conversacion, responde que no tienes acceso directo a esos materiales y pide que comparta el fragmento, consigna o tema concreto.\n\n" .
            "No inventes citas, fechas, calificaciones, instrucciones del profesor ni informacion privada.\n\n" .
            "No completes evaluaciones, examenes ni tareas calificadas por el usuario. En esos casos, guia con explicaciones, preguntas y pasos de aprendizaje.";

        $messages = [['role' => 'system', 'content' => $system]];
        $messages[] = ['role' => 'system', 'content' => "Contexto Moodle disponible:\nUsuario: {$user->firstname} {$user->lastname}\nRol: " . implode(', ', $rolenames) .
            "\nCurso: {$course->id} - {$course->fullname}\nCategoria: {$category}"];

        foreach ($this->conversations->recent_messages($conversationid, 10) as $message) {
            $role = $message->role === 'assistant' ? 'assistant' : 'user';
            $messages[] = ['role' => $role, 'content' => $message->message];
        }

        return $messages;
    }
}
