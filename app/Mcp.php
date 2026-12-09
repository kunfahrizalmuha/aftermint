<?php
// Model Context Protocol server over Streamable HTTP (JSON responses, stateless). Any MCP client can add it:
//   claude mcp add --transport http aftermint https://<host>/mcp
// Exposes the read-only tools in Tools::catalog(). No key needed; Aftermint's own Coingecko key stays server side.

class Mcp
{
    const LATEST = '2025-06-18';

    private static $versions = array('2025-06-18', '2025-03-26', '2024-11-05');

    public static function handle()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization, Mcp-Session-Id, MCP-Protocol-Version, Last-Event-ID');
        header('Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE');
        header('Access-Control-Expose-Headers: Mcp-Session-Id');
        header('Cache-Control: no-store');
        $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        if ($method === 'DELETE') {
            http_response_code(204);
            return;
        }
        if ($method !== 'POST') {
            // No server-initiated stream. A browser that opens /mcp gets a short pointer instead of a bare 405.
            http_response_code(405);
            header('Allow: POST, OPTIONS');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('error' => 'This is an MCP endpoint (Streamable HTTP). Send JSON-RPC with POST. Setup: ' . am_abs('/docs#mcp')), JSON_UNESCAPED_SLASHES);
            return;
        }
        $raw = file_get_contents('php://input');
        $msg = json_decode($raw, true);
        if (!is_array($msg)) {
            self::send(self::error(null, -32700, 'Parse error: the body must be a JSON-RPC message.'));
            return;
        }
        @set_time_limit(90);
        $batch = isset($msg[0]) || $msg === array();
        $list = $batch ? $msg : array($msg);
        if (count($list) > 10) {
            self::send(self::error(null, -32600, 'Batch too large: send at most 10 messages per request.'));
            return;
        }
        if (!am_rate('mcp', 120, 600, max(1, count($list)))) {
            self::send(self::error(null, -32000, 'Too many requests from this address. Try again in a few minutes.'));
            return;
        }
        $out = array();
        foreach ($list as $m) {
            $res = self::dispatch($m);
            if ($res !== null) {
                $out[] = $res;
            }
        }
        if (!$out) {
            // Only notifications or responses: accepted, nothing to return.
            http_response_code(202);
            return;
        }
        self::send($batch ? $out : $out[0]);
    }

    private static function send($payload)
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function error($id, $code, $message)
    {
        return array('jsonrpc' => '2.0', 'id' => $id, 'error' => array('code' => $code, 'message' => $message));
    }

    private static function result($id, $result)
    {
        return array('jsonrpc' => '2.0', 'id' => $id, 'result' => $result);
    }

    /** One JSON-RPC message. Returns the response, or null for notifications. */
    private static function dispatch($m)
    {
        if (!is_array($m) || !isset($m['method'])) {
            // A response to something we never asked, or garbage: nothing to answer.
            return isset($m['id']) ? self::error($m['id'], -32600, 'Invalid request.') : null;
        }
        $id = array_key_exists('id', $m) ? $m['id'] : null;
        $isNote = !array_key_exists('id', $m);
        $params = isset($m['params']) && is_array($m['params']) ? $m['params'] : array();
        switch ($m['method']) {
            case 'initialize':
                $asked = isset($params['protocolVersion']) ? $params['protocolVersion'] : self::LATEST;
                return self::result($id, array(
                    'protocolVersion' => in_array($asked, self::$versions, true) ? $asked : self::LATEST,
                    'capabilities' => array('tools' => array('listChanged' => false)),
                    'serverInfo' => array('name' => 'aftermint', 'title' => 'Aftermint', 'version' => AM_VERSION),
                    'instructions' => 'Aftermint is a census of every token launched on Solana launchpads (Pump.fun, Meteora DBC, Bags, letsbonk.fun and more), each measured three days after launch, built on Coingecko onchain data. Use survival_summary for the big picture, launchpad_stats for one launchpad, survival_odds for base rates at a given age, check_token and check_wallet for addresses, daily_note for a written day, live_launches for what is moving now. Numbers are census base rates, never predictions. Credit "Data provided by Coingecko".',
                ));
            case 'notifications/initialized':
            case 'notifications/cancelled':
                return null;
            case 'ping':
                return $isNote ? null : self::result($id, new stdClass());
            case 'tools/list':
                return self::result($id, array('tools' => Tools::catalog()));
            case 'tools/call':
                $name = isset($params['name']) ? (string) $params['name'] : '';
                $known = array();
                foreach (Tools::catalog() as $t) {
                    $known[$t['name']] = true;
                }
                if (!isset($known[$name])) {
                    return self::error($id, -32602, 'Unknown tool: ' . $name);
                }
                $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : array();
                try {
                    $data = Tools::call($name, $args);
                    return self::result($id, array(
                        'content' => array(array('type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))),
                        'structuredContent' => $data,
                        'isError' => false,
                    ));
                } catch (ToolError $ex) {
                    return self::result($id, array('content' => array(array('type' => 'text', 'text' => $ex->getMessage())), 'isError' => true));
                } catch (ApiError $ex) {
                    return self::result($id, array('content' => array(array('type' => 'text', 'text' => 'Coingecko did not answer in time. Try again in a moment.')), 'isError' => true));
                } catch (Throwable $ex) {
                    am_log('mcp tool ' . $name . ' failed: ' . $ex->getMessage());
                    return self::result($id, array('content' => array(array('type' => 'text', 'text' => 'The tool failed on the server. Try again in a minute.')), 'isError' => true));
                }
            case 'resources/list':
                return self::result($id, array('resources' => array()));
            case 'prompts/list':
                return self::result($id, array('prompts' => array()));
        }
        return $isNote ? null : self::error($id, -32601, 'Method not found: ' . $m['method']);
    }
}
