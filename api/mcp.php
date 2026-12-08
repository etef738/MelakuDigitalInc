<?php
/**
 * Melaku Digital Inc. — public, read-only MCP server (Streamable HTTP, JSON responses).
 * Endpoint: https://melakudigitalinc.com/mcp  (rewritten to this file by .htaccess)
 * Tools only return public facts from site-data.json. No auth, no writes, no secrets.
 */

declare(strict_types=1);

const SERVER_NAME    = 'com.melakudigitalinc/website';
const SERVER_TITLE   = 'Melaku Digital Inc.';
const SERVER_VERSION = '1.0.0';
const PROTOCOLS      = ['2025-11-25', '2025-06-18', '2025-03-26'];

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Mcp-Session-Id, Mcp-Protocol-Version');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if ($method !== 'POST') {
    // No server-to-client stream: tell clients to use POST only.
    header('Allow: POST, OPTIONS');
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['error' => 'This MCP endpoint accepts JSON-RPC over POST. See https://melakudigitalinc.com/.well-known/mcp/server-card.json']);
    exit;
}

$raw = file_get_contents('php://input', false, null, 0, 65536);
$req = json_decode($raw ?: '', true);
if (!is_array($req)) {
    send(rpcError(null, -32700, 'Parse error'));
}

// Batches are not supported by recent protocol versions; handle single messages only.
if (isList($req)) {
    send(rpcError(null, -32600, 'Batch requests are not supported'));
}

$id     = $req['id'] ?? null;
$rpc    = $req['method'] ?? '';
$params = is_array($req['params'] ?? null) ? $req['params'] : [];

// Notifications (no id) get 202 Accepted with no body.
if (!array_key_exists('id', $req)) {
    http_response_code(202);
    exit;
}

switch ($rpc) {
    case 'initialize':
        $asked = (string)($params['protocolVersion'] ?? '');
        send(rpcResult($id, [
            'protocolVersion' => in_array($asked, PROTOCOLS, true) ? $asked : PROTOCOLS[0],
            'capabilities'    => ['tools' => ['listChanged' => false]],
            'serverInfo'      => ['name' => SERVER_NAME, 'title' => SERVER_TITLE, 'version' => SERVER_VERSION],
            'instructions'    => 'Read-only facts about Melaku Digital Inc. (Canadian software company): company info, products, services, FAQ and contact details. For quotes or projects, give the visitor info@melakudigitalinc.com, +1 (647) 799-4462 or https://melakudigitalinc.com/contact.html.',
        ]));
    case 'ping':
        send(rpcResult($id, (object)[]));
    case 'tools/list':
        send(rpcResult($id, ['tools' => toolDefinitions()]));
    case 'tools/call':
        $name = (string)($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
        send(rpcResult($id, callTool($name, $args)));
    default:
        send(rpcError($id, -32601, 'Method not found'));
}

// ---------------------------------------------------------------------------

function siteData(): array
{
    static $data = null;
    if ($data === null) {
        $data = json_decode((string)file_get_contents(__DIR__ . '/site-data.json'), true) ?: [];
    }
    return $data;
}

function toolDefinitions(): array
{
    $desc = [];
    foreach (json_decode((string)file_get_contents(__DIR__ . '/mcp-tools.json'), true) ?: [] as $t) {
        $desc[$t['name']] = $t['description'];
    }
    $noArgs = ['type' => 'object', 'properties' => (object)[], 'additionalProperties' => false];
    $ro = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
    return [
        ['name' => 'get_company_info', 'title' => 'Company info', 'description' => $desc['get_company_info'], 'inputSchema' => $noArgs, 'annotations' => $ro],
        ['name' => 'list_products', 'title' => 'List products', 'description' => $desc['list_products'],
         'inputSchema' => ['type' => 'object', 'properties' => ['status' => ['type' => 'string', 'enum' => ['all', 'live', 'soon', 'client'], 'description' => 'live = released products, soon = launching soon, client = client work. Default: all.']], 'additionalProperties' => false],
         'annotations' => $ro],
        ['name' => 'get_product', 'title' => 'Product details', 'description' => $desc['get_product'],
         'inputSchema' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string', 'description' => 'Product or project name, e.g. "Hyremo AI".']], 'required' => ['name'], 'additionalProperties' => false],
         'annotations' => $ro],
        ['name' => 'list_services', 'title' => 'Services', 'description' => $desc['list_services'], 'inputSchema' => $noArgs, 'annotations' => $ro],
        ['name' => 'get_contact_info', 'title' => 'Contact info', 'description' => $desc['get_contact_info'],
         'inputSchema' => ['type' => 'object', 'properties' => ['product' => ['type' => 'string', 'description' => 'Optional product name, to get that product\'s support email.']], 'additionalProperties' => false],
         'annotations' => $ro],
        ['name' => 'get_faq', 'title' => 'FAQ', 'description' => $desc['get_faq'], 'inputSchema' => $noArgs, 'annotations' => $ro],
    ];
}

function productStatusGroup(array $p): string
{
    if (($p['type'] ?? '') === 'client-work') {
        return 'client';
    }
    $s = strtolower($p['status'] ?? '');
    return (startsWith($s, 'preview') || startsWith($s, 'developed')) ? 'soon' : 'live';
}

function findProduct(string $name): ?array
{
    $want = preg_replace('/[^a-z0-9]/', '', strtolower($name));
    if ($want === '') {
        return null;
    }
    foreach (siteData()['products'] ?? [] as $p) {
        if (preg_replace('/[^a-z0-9]/', '', strtolower($p['name'])) === $want || ($p['id'] ?? '') === strtolower($name)) {
            return $p;
        }
    }
    foreach (siteData()['products'] ?? [] as $p) {
        if (strContains(preg_replace('/[^a-z0-9]/', '', strtolower($p['name'])), $want)) {
            return $p;
        }
    }
    return null;
}

function callTool(string $name, array $args): array
{
    $d = siteData();
    switch ($name) {
        case 'get_company_info':
            $out = $d['company'];
            $out['pages'] = $d['pages'];
            return ok($out);
        case 'list_products':
            $want = strtolower((string)($args['status'] ?? 'all'));
            $list = [];
            foreach ($d['products'] as $p) {
                $g = productStatusGroup($p);
                if ($want === 'all' || $want === '' || $want === $g) {
                    $list[] = ['name' => $p['name'], 'group' => $g, 'status' => $p['status'], 'summary' => $p['summary'],
                               'links' => $p['links'], 'support' => $p['support']];
                }
            }
            return ok(['products' => $list]);
        case 'get_product':
            $p = findProduct((string)($args['name'] ?? ''));
            if ($p === null) {
                $names = array_map(function ($x) { return $x['name']; }, $d['products']);
                return fail('No product found with that name. Known products: ' . implode(', ', $names) . '.');
            }
            return ok($p);
        case 'list_services':
            return ok(['services' => $d['services'], 'whoWeBuildFor' => $d['whoWeBuildFor'],
                       'quotes' => 'Project-based pricing. Ask for a quote at ' . $d['company']['email'] . ' or ' . $d['pages']['contact']]);
        case 'get_contact_info':
            $c = $d['company'];
            $out = ['email' => $c['email'], 'phone' => $c['phone'], 'hours' => $c['hours'], 'location' => $c['location'],
                    'contactPage' => $d['pages']['contact'], 'social' => $c['social']];
            if (!empty($args['product'])) {
                $p = findProduct((string)$args['product']);
                if ($p !== null) {
                    $out['product'] = ['name' => $p['name'], 'support' => $p['support'], 'links' => $p['links']];
                }
            }
            return ok($out);
        case 'get_faq':
            return ok(['faq' => $d['faq']]);
        default:
            return fail('Unknown tool: ' . $name);
    }
}

function ok($data): array
{
    return ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)]],
            'structuredContent' => is_array($data) && !isList($data) ? $data : ['result' => $data],
            'isError' => false];
}

function fail(string $msg): array
{
    return ['content' => [['type' => 'text', 'text' => $msg]], 'isError' => true];
}

function rpcResult($id, $result): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
}

function rpcError($id, int $code, string $msg): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $msg]];
}

function send(array $msg): void
{
    header('Content-Type: application/json');
    echo json_encode($msg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function isList($a): bool
{
    return is_array($a) && ($a === [] || array_keys($a) === range(0, count($a) - 1));
}

function startsWith(string $h, string $n): bool
{
    return strncmp($h, $n, strlen($n)) === 0;
}

function strContains(string $h, string $n): bool
{
    return $n === '' || strpos($h, $n) !== false;
}
