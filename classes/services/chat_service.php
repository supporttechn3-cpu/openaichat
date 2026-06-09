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
    private const FALLBACK = 'I could not find enough information in the course materials to answer that question.';
    private const NO_CONTEXT = 'Todavía no tengo materiales del curso disponibles para consultar. Puedo saludarte y explicarte cómo funciono, pero para responder preguntas sobre el contenido del curso necesito que la indexación esté habilitada y que el curso haya sido reindexado.';
    private const GREETING = '¡Hola! Soy el asistente del curso. Puedo ayudarte a orientarte, explicar cómo puedo trabajar contigo y, cuando los materiales del curso estén indexados, responder preguntas usando únicamente ese contenido.';
    private const HELP = 'Puedo ayudarte de estas formas: responder preguntas basadas en los materiales indexados del curso, resumir o aclarar conceptos del contenido disponible, guiarte con preguntas para estudiar y explicar temas paso a paso. No invento información, no uso contenido externo cuando no hay contexto del curso y no resuelvo directamente evaluaciones o tareas calificadas.';

    /** @var config_service */
    private $config;
    /** @var rag_service */
    private $rag;
    /** @var openai_client */
    private $client;
    /** @var conversation_repository */
    private $conversations;
    /** @var log_repository */
    private $logs;

    public function __construct(?config_service $config = null, ?rag_service $rag = null, ?openai_client $client = null, ?conversation_repository $conversations = null, ?log_repository $logs = null) {
        $this->config = $config ?? new config_service();
        $this->rag = $rag ?? new rag_service($this->config);
        $this->client = $client ?? new openai_client($this->config);
        $this->conversations = $conversations ?? new conversation_repository();
        $this->logs = $logs ?? new log_repository();
    }

    public function send(int $userid, int $courseid, string $question): array {
        global $DB, $USER;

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

        $retrieval = $this->rag->retrieve($courseid, $question);
        if ($retrieval['context'] === '') {
            $status = !empty($retrieval['disabled']) ? 'indexingdisabled' : (!empty($retrieval['degraded']) ? 'degraded' : 'unanswered');
            $answer = $this->answer_without_context($question);
            $this->conversations->add_message($conversationid, null, 'assistant', $answer, 0, ['status' => $status]);
            $this->logs->log((object)[
                'userid' => $userid,
                'courseid' => $courseid,
                'question' => $question,
                'answer' => $answer,
                'confidence' => 0,
                'status' => $status,
            ]);
            return ['answer' => $answer, 'conversationid' => $conversationid, 'confidence' => 0, 'status' => $status];
        }

        $messages = $this->build_messages($courseid, $userid, $conversationid, $question, $retrieval['context']);
        $response = $this->client->chat($messages);
        $answer = $response['choices'][0]['message']['content'] ?? self::FALLBACK;
        $usage = $response['usage'] ?? [];
        $prompttokens = (int)($usage['prompt_tokens'] ?? 0);
        $completiontokens = (int)($usage['completion_tokens'] ?? 0);
        $totaltokens = (int)($usage['total_tokens'] ?? ($prompttokens + $completiontokens));
        $cost = (new cost_estimator_service())->estimate($this->config->chat_model(), $prompttokens, $completiontokens);

        $this->conversations->add_message($conversationid, null, 'assistant', $answer, $completiontokens, ['confidence' => $retrieval['confidence']]);
        $this->logs->log((object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'question' => $question,
            'answer' => $answer,
            'tokens_prompt' => $prompttokens,
            'tokens_completion' => $completiontokens,
            'total_tokens' => $totaltokens,
            'estimated_cost' => $cost,
            'confidence' => $retrieval['confidence'],
            'status' => $retrieval['confidence'] < $this->config->similarity_threshold() ? 'lowconfidence' : 'ok',
        ]);

        return ['answer' => $answer, 'conversationid' => $conversationid, 'confidence' => $retrieval['confidence'], 'status' => 'ok'];
    }

    private function build_messages(int $courseid, int $userid, int $conversationid, string $question, string $context): array {
        global $DB;

        $course = get_course($courseid);
        $category = $DB->get_field('course_categories', 'name', ['id' => $course->category]) ?: '';
        $user = \core_user::get_user($userid, 'id, firstname, lastname');
        $roles = get_user_roles(\context_course::instance($courseid), $userid, true);
        $rolenames = array_map(static function($role): string {
            return role_get_name($role);
        }, $roles);

        $system = "You are an academic assistant integrated into Moodle.\n\n" .
            "You must answer only using the provided context.\n\n" .
            "If the answer cannot be found in the provided context, respond:\n\n" .
            "'I could not find enough information in the course materials to answer that question.'\n\n" .
            "Never invent information.\n\nNever fabricate citations.\n\nNever use external knowledge when course content exists.\n\n" .
            "Provide pedagogical explanations.\n\nDo not complete graded assignments for students.\n\n" .
            "Do not provide direct solutions to assessments.\n\nGuide students toward understanding through explanations and questions.";

        $messages = [['role' => 'system', 'content' => $system]];
        $messages[] = ['role' => 'system', 'content' => "Usuario: {$user->firstname} {$user->lastname}\nRol: " . implode(', ', $rolenames) .
            "\nCurso: {$course->id} - {$course->fullname}\nCategoria: {$category}\nContexto del curso:\n{$context}"];

        foreach ($this->conversations->recent_messages($conversationid, 10) as $message) {
            $role = $message->role === 'assistant' ? 'assistant' : 'user';
            $messages[] = ['role' => $role, 'content' => $message->message];
        }

        return $messages;
    }

    private function answer_without_context(string $question): string {
        $normalised = \core_text::strtolower(trim($question));
        $normalised = preg_replace('/[^\p{L}\p{N}\s]/u', '', $normalised);
        $normalised = preg_replace('/\s+/u', ' ', (string)$normalised);

        if (preg_match('/^(hola|hello|hi|buenas|buenos dias|buenas tardes|buenas noches)$/u', $normalised)) {
            return self::GREETING;
        }

        if (preg_match('/(que puedes hacer|en que me puedes ayudar|en que puedes ayudar|como me ayudas|para que sirves|que haces|ayuda)/u', $normalised)) {
            return self::HELP;
        }

        return self::NO_CONTEXT;
    }
}
