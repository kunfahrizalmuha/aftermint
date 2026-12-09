<?php
// Optional Claude engine for the Ask bubble. Raw HTTP to the Messages API (the PHP SDK needs a newer PHP than
// this project targets). Claude gets the same read-only tools as the MCP server and loops until it answers.
// Only used when ANTHROPIC_API_KEY is set; any failure returns null and the built-in engine answers instead.

class Claude
{
    const URL = 'https://api.anthropic.com/v1/messages';
    const MAX_ROUNDS = 4;

    private static function system()
    {
        return "You are the assistant on Aftermint, a website with a census of every token launched on Solana launchpads, each measured three days after launch, built on Coingecko onchain data.\n"
            . "Answer questions with the tools. Every number you give must come from a tool result in this conversation; if the tools cannot answer, say so.\n"
            . "Census odds are base rates for similar tokens, never predictions, and you never give buy or sell advice.\n"
            . "Write in English, at most about 120 words, plain sentences. You may use **bold**, short '- ' lists and markdown links to pages on this site. Never use em dashes.\n"
            . "When you use market or token data, end with: Data provided by Coingecko.\n"
            . 'Today is ' . gmdate('Y-m-d') . ' (UTC). Site root: ' . am_abs('/') . '.';
    }

    private static function tools()
    {
        $out = array();
        foreach (Tools::catalog() as $t) {
            $schema = $t['inputSchema'];
            if (!isset($schema['properties']) || $schema['properties'] instanceof stdClass || $schema['properties'] === array()) {
                $schema['properties'] = new stdClass();
            }
            $out[] = array('name' => $t['name'], 'description' => $t['description'], 'input_schema' => $schema);
        }
        return $out;
    }

    /**
     * $msgs: [{role, text}] from the browser. Earlier turns go back as plain text; within this turn, Claude's
     * full content (thinking and tool_use blocks included) is appended unchanged before each tool_result message.
     */
    public static function answer($msgs)
    {
        $messages = array();
        foreach ($msgs as $m) {
            $messages[] = array('role' => $m['role'], 'content' => $m['text']);
        }
        if ($messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        $links = array();
        for ($round = 0; $round <= self::MAX_ROUNDS; $round++) {
            $res = self::request($messages);
            Agent::countLlm();
            $stop = isset($res['stop_reason']) ? $res['stop_reason'] : '';
            $content = isset($res['content']) && is_array($res['content']) ? $res['content'] : array();
            if ($stop === 'refusal') {
                return array('reply' => 'I cannot help with that one. Ask me about Solana launch survival, launchpads, or a token or wallet address.', 'links' => array(), 'engine' => 'claude');
            }
            if ($stop !== 'tool_use') {
                $text = '';
                foreach ($content as $b) {
                    if (isset($b['type']) && $b['type'] === 'text') {
                        $text .= $b['text'];
                    }
                }
                $text = trim(str_replace(array("\xE2\x80\x94", "\xE2\x80\x93"), array(', ', '-'), $text));
                if ($text === '') {
                    return null;
                }
                return array('reply' => $text, 'links' => array_values($links), 'engine' => 'claude');
            }
            if ($round === self::MAX_ROUNDS) {
                return null;
            }
            // Run every tool call of this turn and return all results in one user message.
            $messages[] = array('role' => 'assistant', 'content' => $content);
            $results = array();
            foreach ($content as $b) {
                if (!isset($b['type']) || $b['type'] !== 'tool_use') {
                    continue;
                }
                $input = isset($b['input']) && is_array($b['input']) ? $b['input'] : array();
                try {
                    $data = Tools::call($b['name'], $input);
                    if (isset($data['url'])) {
                        $links[$data['url']] = array('label' => 'Open on Aftermint', 'url' => $data['url']);
                    }
                    $results[] = array('type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                } catch (Throwable $ex) {
                    $msg = ($ex instanceof ToolError) ? $ex->getMessage() : 'The tool failed on the server.';
                    $results[] = array('type' => 'tool_result', 'tool_use_id' => $b['id'], 'content' => $msg, 'is_error' => true);
                }
            }
            if (!$results) {
                return null;
            }
            $messages[] = array('role' => 'user', 'content' => $results);
        }
        return null;
    }

    private static function request($messages)
    {
        $body = array(
            'model' => am_env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
            'max_tokens' => 16000,
            'system' => self::system(),
            'tools' => self::tools(),
            'output_config' => array('effort' => 'low'),
            'fallbacks' => 'default',
            'messages' => $messages,
        );
        $ch = curl_init(self::URL);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => array(
                'content-type: application/json',
                'x-api-key: ' . am_env('ANTHROPIC_API_KEY'),
                'anthropic-version: 2026-10-21',
                'anthropic-beta: server-side-fallback-2026-07-01',
            ),
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $j = $raw ? json_decode($raw, true) : null;
        if ($status !== 200 || !is_array($j)) {
            $type = is_array($j) && isset($j['error']['type']) ? $j['error']['type'] : ($err ?: 'http ' . $status);
            throw new Exception('Claude API ' . $status . ' ' . $type);
        }
        return $j;
    }
}
