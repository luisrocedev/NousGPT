<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  Ollama API helpers                                             ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function fetch_ollama_tags(): ?array
{
    if (!OLLAMA_ENABLED) {
        return null;
    }

    $baseUrl  = rtrim(OLLAMA_BASE_URL, '/');
    $endpoint = $baseUrl . '/api/tags';

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET        => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);

    $result   = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($result) || $result === '' || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($result, true);
    return is_array($decoded) ? $decoded : null;
}

function get_ollama_model_names(): array
{
    $tags = fetch_ollama_tags();
    if (!is_array($tags)) {
        return [];
    }

    $models = $tags['models'] ?? [];
    if (!is_array($models)) {
        return [];
    }

    $names = [];
    foreach ($models as $model) {
        $name = trim((string) ($model['name'] ?? ''));
        if ($name !== '') {
            $names[] = $name;
        }
    }

    return array_values(array_unique($names));
}

function resolve_ollama_model(?string $requestedModel): string
{
    $requested = trim((string) $requestedModel);
    if ($requested === '') {
        return OLLAMA_MODEL;
    }

    $models = get_ollama_model_names();
    if (!$models) {
        return OLLAMA_MODEL;
    }

    return in_array($requested, $models, true) ? $requested : OLLAMA_MODEL;
}

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  Message building                                               ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function build_chat_messages(string $systemPrompt, string $message, array $history): array
{
    $messages = [
        ['role' => 'system', 'content' => $systemPrompt],
    ];

    $recentHistory = array_slice($history, - (MAX_HISTORY_MESSAGES));
    foreach ($recentHistory as $item) {
        $role    = $item['role'] ?? 'user';
        $content = trim((string) ($item['contenido'] ?? ''));
        if ($content !== '' && in_array($role, ['user', 'assistant', 'system'], true)) {
            $messages[] = ['role' => $role, 'content' => $content];
        }
    }

    $messages[] = ['role' => 'user', 'content' => $message];
    return $messages;
}

function estimate_tokens(string $text): int
{
    return (int) ceil(mb_strlen($text) / 3.5);
}

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  Ollama provider                                                ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function generate_ollama_reply(string $systemPrompt, string $message, array $history, ?string $model = null): ?string
{
    if (!OLLAMA_ENABLED) {
        return null;
    }

    $baseUrl  = rtrim(OLLAMA_BASE_URL, '/');
    $endpoint = $baseUrl . '/api/chat';
    $messages = build_chat_messages($systemPrompt, $message, $history);
    $resolved = resolve_ollama_model($model);

    $payload = [
        'model'    => $resolved,
        'messages' => $messages,
        'stream'   => false,
        'options'  => [
            'temperature' => 0.6,
            'num_predict' => 2048,
        ],
    ];

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => OLLAMA_TIMEOUT_SECONDS,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $result   = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($result) || $result === '' || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($result, true);
    $content = $decoded['message']['content'] ?? null;

    if (!is_string($content)) {
        return null;
    }

    $content = trim($content);
    return $content !== '' ? $content : null;
}

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  OpenAI provider                                                ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function generate_openai_reply(string $systemPrompt, string $message, array $history): ?string
{
    $apiKey = getenv('OPENAI_API_KEY');
    if (!$apiKey) {
        return null;
    }

    $payloadMessages = build_chat_messages($systemPrompt, $message, $history);

    $payload = [
        'model'       => OPENAI_MODEL,
        'messages'    => $payloadMessages,
        'temperature' => 0.6,
        'max_tokens'  => 2048,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => OPENAI_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $result   = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($result === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($result, true);
    return $decoded['choices'][0]['message']['content'] ?? null;
}

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  Local fallback (sin IA)                                        ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function generate_local_reply(string $systemPrompt, string $message, array $history): string
{
    $normalized = mb_strtolower(trim($message));

    if ($normalized === '') {
        return 'No he recibido texto. Escríbeme una pregunta concreta y te ayudo.';
    }

    $patterns = [
        'orm'                                                     => "**ORM (Object-Relational Mapping)**\n\nEn ORM mapeas clases a tablas. Un patrón útil es:\n\n```php\n\$stmt = \$pdo->prepare('SELECT * FROM usuarios WHERE email = ?');\n\$stmt->execute([\$email]);\n\$usuario = \$stmt->fetch(PDO::FETCH_ASSOC);\n```\n\nVentajas: abstracción, seguridad, mantenimiento. Desventajas: rendimiento en queries complejas.",
        'sql injection|inyeccion'                                 => "**Prevención de SQL Injection**\n\nUsa **sentencias preparadas** siempre:\n\n```php\n// ❌ Vulnerable\n\$query = \"SELECT * FROM usuarios WHERE email = '\$email'\";\n\n// ✅ Seguro\n\$stmt = \$pdo->prepare('SELECT * FROM usuarios WHERE email = ?');\n\$stmt->execute([\$email]);\n```\n\nNunca concatenes datos del usuario directamente en SQL.",
        'normaliza|normalización'                                 => "**Normalización de bases de datos**\n\n- **1FN:** Atributos atómicos (sin datos compuestos)\n- **2FN:** Sin dependencias parciales de la clave\n- **3FN:** Sin dependencias transitivas\n\nEjemplo: separar `dirección` en `calle`, `ciudad`, `cp` cumple 1FN.",
        'transaccion|transacciones|transaction'                   => "**Transacciones en PHP/PDO**\n\n```php\ntry {\n    \$pdo->beginTransaction();\n    \$pdo->exec(\"UPDATE cuentas SET saldo = saldo - 100 WHERE id = 1\");\n    \$pdo->exec(\"UPDATE cuentas SET saldo = saldo + 100 WHERE id = 2\");\n    \$pdo->commit();\n} catch (Exception \$e) {\n    \$pdo->rollBack();\n}\n```\n\nGarantizan ACID: Atomicidad, Consistencia, Aislamiento, Durabilidad.",
        'pdo|prepared statement|sentencia preparada'              => "**PDO y Prepared Statements**\n\nPDO es la interfaz estándar de PHP para acceso a bases de datos:\n\n```php\n\$pdo = new PDO('mysql:host=localhost;dbname=test', 'user', 'pass');\n\$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);\n\n\$stmt = \$pdo->prepare('INSERT INTO usuarios (nombre, email) VALUES (?, ?)');\n\$stmt->execute(['Juan', 'juan@dam2.com']);\n```",
        'crud|crear|leer|actualizar|eliminar'                     => "**Operaciones CRUD con PDO**\n\n- **Create:** `INSERT INTO tabla (col) VALUES (?)`\n- **Read:** `SELECT * FROM tabla WHERE id = ?`\n- **Update:** `UPDATE tabla SET col = ? WHERE id = ?`\n- **Delete:** `DELETE FROM tabla WHERE id = ?`\n\nSiempre usa prepared statements y verifica `rowCount()` tras modificaciones.",
        'hola|buenas|hey'                                         => "¡Hola! 👋 Soy tu **tutor de Acceso a datos**.\n\nPuedo ayudarte con:\n- **SQL y modelado** de bases de datos\n- **PDO** y sentencias preparadas\n- **ORM** y patrones de acceso a datos\n- **Transacciones** y concurrencia\n- **Normalización** y diseño relacional\n\n¿Sobre qué tema quieres profundizar?",
    ];

    foreach ($patterns as $pattern => $response) {
        if (preg_match('/(' . $pattern . ')/iu', $normalized)) {
            return $response;
        }
    }

    $lastTurns   = array_slice($history, -4);
    $contextHint = '';
    foreach ($lastTurns as $turn) {
        if (($turn['role'] ?? '') === 'user') {
            $contextHint = (string) ($turn['contenido'] ?? '');
        }
    }

    return "Como tutor de **Acceso a datos DAM2**, te recomiendo:\n\n"
        . "1. **Definir tablas y relaciones** con claves foráneas\n"
        . "2. **Usar consultas preparadas** para seguridad\n"
        . "3. **Implementar transacciones** para operaciones críticas\n"
        . "4. **Validar datos** tanto en cliente como servidor\n\n"
        . ($contextHint !== '' ? "_Conectándolo con tu consulta anterior sobre: \"{$contextHint}\"_\n\n" : '')
        . '¿Quieres que profundice en alguno de estos puntos con código de ejemplo?';
}

/* ╔══════════════════════════════════════════════════════════════════╗
   ║  Orchestrator — Ollama → OpenAI → Local fallback                ║
   ╚══════════════════════════════════════════════════════════════════╝ */

function generate_assistant_reply(string $systemPrompt, string $message, array $history, ?string $model = null): string
{
    $ollama = generate_ollama_reply($systemPrompt, $message, $history, $model);
    if ($ollama !== null && trim($ollama) !== '') {
        return trim($ollama);
    }

    $openAI = generate_openai_reply($systemPrompt, $message, $history);
    if ($openAI !== null && trim($openAI) !== '') {
        return trim($openAI);
    }

    return generate_local_reply($systemPrompt, $message, $history);
}
