<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\api;

use local_openaichat\services\config_service;

/**
 * Small OpenAI HTTP client wrapper.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class openai_client {
    /** @var config_service */
    private $config;

    public function __construct(?config_service $config = null) {
        $this->config = $config ?? new config_service();
    }

    /**
     * @param string $input
     * @return array
     */
    public function create_embedding(string $input): array {
        $response = $this->request('/embeddings', [
            'model' => $this->config->embedding_model(),
            'input' => $input,
        ]);

        return $response['data'][0]['embedding'] ?? [];
    }

    /**
     * @param array $messages
     * @return array
     */
    public function chat(array $messages): array {
        return $this->request('/chat/completions', [
            'model' => $this->config->chat_model(),
            'messages' => $messages,
            'max_tokens' => $this->config->max_tokens(),
            'temperature' => $this->config->temperature(),
        ]);
    }

    /**
     * @param string $path
     * @param array $payload
     * @return array
     */
    private function request(string $path, array $payload): array {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');

        $apikey = $this->config->api_key();
        if ($apikey === '') {
            throw new \moodle_exception('missingapikey', 'local_openaichat');
        }

        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $apikey,
            'Content-Type: application/json',
        ]);

        $raw = $curl->post('https://api.openai.com/v1' . $path, json_encode($payload), [
            'CURLOPT_TIMEOUT' => 45,
            'CURLOPT_CONNECTTIMEOUT' => 10,
            'CURLOPT_RETURNTRANSFER' => true,
        ]);

        $info = $curl->get_info();
        $status = (int)($info['http_code'] ?? 0);
        $decoded = json_decode($raw, true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $message = $decoded['error']['message'] ?? get_string('openaierror', 'local_openaichat');
            throw new \moodle_exception('openaierror', 'local_openaichat', '', null, $message);
        }

        return $decoded;
    }
}
