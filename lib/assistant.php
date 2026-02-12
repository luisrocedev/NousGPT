<?php

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function fetch_ollama_tags(): ?array
{
    if (!OLLAMA_ENABLED) {
        return null;
    }

    $baseUrl = rtrim(OLLAMA_BASE_URL, '/');
    $endpoint = $baseUrl . '/api/tags';

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_TIMEOUT => OLLAMA_TIMEOUT_SECONDS,
    ]);

    $result = curl_exec($ch);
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

function build_chat_messages(string $systemPrompt, string $message, array $history): array
{
    $messages = [
        ['role' => 'system', 'content' => $systemPrompt],
    ];

    $recentHistory = array_slice($history, -20);
    foreach ($recentHistory as $item) {
        $role = $item['role'] ?? 'user';
        $content = trim((string) ($item['contenido'] ?? ''));
        if ($content !== '' && in_array($role, ['user', 'assistant', 'system'], true)) {
            $messages[] = ['role' => $role, 'content' => $content];
        }
    }

    $messages[] = ['role' => 'user', 'content' => $message];

    return $messages;
}

function generate_ollama_reply(string $systemPrompt, string $message, array $history, ?string $model = null): ?string
{
    if (!OLLAMA_ENABLED) {
        return null;
    }

    $baseUrl = rtrim(OLLAMA_BASE_URL, '/');
    $endpoint = $baseUrl . '/api/chat';
    $messages = build_chat_messages($systemPrompt, $message, $history);
    $resolvedModel = resolve_ollama_model($model);

    $payload = [
        'model' => $resolvedModel,
        'messages' => $messages,
        'stream' => false,
        'options' => [
            'temperature' => 0.6,
        ],
    ];

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => OLLAMA_TIMEOUT_SECONDS,
    ]);

    $result = curl_exec($ch);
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

function generate_local_reply(string $systemPrompt, string $message, array $history): string
{
    $normalized = mb_strtolower(trim($message));

    if ($normalized === '') {
        return 'No he recibido texto. Escríbeme una pregunta concreta y te ayudo.';
    }

    if (str_contains($normalized, 'orm')) {
        return "En ORM mapeas clases a tablas. Un patrón útil es: entidad `Usuario`, repositorio para CRUD, y consultas parametrizadas para evitar SQL injection.";
    }

    if (str_contains($normalized, 'sql injection') || str_contains($normalized, 'inyeccion')) {
        return "Usa sentencias preparadas siempre. Ejemplo: `prepare('SELECT * FROM usuarios WHERE email = ?')` + `execute([\$email])`. Nunca concatenes texto del usuario en SQL.";
    }

    if (str_contains($normalized, 'normaliza') || str_contains($normalized, 'normalización')) {
        return "Regla rápida: 1FN (atributos atómicos), 2FN (sin dependencias parciales), 3FN (sin dependencias transitivas). Luego revisa claves y cardinalidades.";
    }

    if (str_contains($normalized, 'hola') || str_contains($normalized, 'buenas')) {
        return '¡Hola! Soy tu tutor de Acceso a datos. Si quieres, empezamos por modelado, SQL, ORM o transacciones.';
    }

    $lastTurns = array_slice($history, -4);
    $contextHint = '';
    foreach ($lastTurns as $turn) {
        if (($turn['role'] ?? '') === 'user') {
            $contextHint = (string) ($turn['contenido'] ?? '');
        }
    }

    return "Te respondo como tutor DAM2. Según tu pregunta, te recomiendo: 1) definir tablas y relaciones, 2) preparar consultas seguras, 3) validar errores y pruebas. "
        . ($contextHint !== '' ? "Conectándolo con tu conversación previa: \"{$contextHint}\". " : '')
        . "Si quieres, te doy ahora el código completo paso a paso.";
}

function generate_openai_reply(string $systemPrompt, string $message, array $history): ?string
{
    $apiKey = getenv('OPENAI_API_KEY');
    if (!$apiKey) {
        return null;
    }

    $payloadMessages = build_chat_messages($systemPrompt, $message, $history);

    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => $payloadMessages,
        'temperature' => 0.6,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);

    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($result === false || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($result, true);
    return $decoded['choices'][0]['message']['content'] ?? null;
}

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
