<?php
/**
 * Passerelle SMS générique par API REST.
 * Aucun fournisseur n'est imposé : l'URL, l'authentification, le format et la lecture de la réponse
 * se décrivent dans config/notifications.php (clé « sms »). Aucun envoi n'est jamais simulé :
 * si le canal n'est pas configuré, send() renvoie une erreur explicite « non configuré ».
 */
class SmsGateway
{
    private array $c;

    public function __construct(?array $config = null)
    {
        $this->c = $config ?? (require __DIR__ . '/../config/notifications.php')['sms'];
    }

    public function isConfigured(): bool
    {
        return !empty($this->c['enabled']) && $this->c['url'] !== '' && filter_var($this->c['url'], FILTER_VALIDATE_URL);
    }

    /** Numéro mobile tunisien -> « +216XXXXXXXX », ou null si invalide (mobiles : 2x, 4x, 5x, 9x). */
    public static function normalize(?string $raw, string $cc = '216'): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '00' . $cc)) {
            $d = substr($d, 2 + strlen($cc));
        } elseif (str_starts_with($d, $cc) && strlen($d) === strlen($cc) + 8) {
            $d = substr($d, strlen($cc));
        }
        return preg_match('/^[2459]\d{7}$/', $d) ? '+' . $cc . $d : null;
    }

    /** @return array{ok:bool,id:?string,error:?string,http:int} */
    public function send(string $toE164, string $message): array
    {
        if (!$this->isConfigured()) {
            return $this->fail('Canal SMS non configuré (voir docs/MODULE_FORMATIONS.md).', 0);
        }
        $local = preg_replace('/^\+' . preg_quote($this->c['country_code'], '/') . '/', '', $toE164);
        $repl = ['{to}' => $toE164, '{to_local}' => $local, '{message}' => $message, '{sender}' => (string) $this->c['sender']];
        $body = $this->fill($this->c['body'], $repl);

        $headers = ['Accept: application/json'];
        $url = $this->c['url'];
        $a = $this->c['auth'];
        switch ($a['type'] ?? 'none') {
            case 'bearer': $headers[] = 'Authorization: Bearer ' . $a['value']; break;
            case 'header': $headers[] = ($a['name'] ?: 'X-Api-Key') . ': ' . $a['value']; break;
            case 'basic':  $headers[] = 'Authorization: Basic ' . base64_encode((string) $a['value']); break;
            case 'query':  $url .= (str_contains($url, '?') ? '&' : '?') . rawurlencode($a['name'] ?: 'api_key') . '=' . rawurlencode((string) $a['value']); break;
        }
        foreach ((array) $this->c['headers'] as $k => $v) {
            $headers[] = $k . ': ' . $v;
        }
        $method = strtoupper($this->c['method'] ?: 'POST');
        if ($this->c['format'] === 'form') {
            $payload = http_build_query($body);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        } else {
            $payload = json_encode($body, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json; charset=utf-8';
        }
        if ($method === 'GET') {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($body);
            $payload = null;
        }

        [$http, $raw, $err] = $this->http($method, $url, $headers, $payload);
        if ($err !== null) {
            return $this->fail('Échec de connexion au fournisseur SMS : ' . $err, 0);
        }
        $json = json_decode($raw, true);
        $ok = $http >= 200 && $http < 300;
        if ($ok && $this->c['success_path'] !== '') {
            $ok = is_array($json) && (string) $this->path($json, $this->c['success_path']) === (string) $this->c['success_value'];
        }
        $id = is_array($json) ? $this->path($json, (string) $this->c['id_path']) : null;
        if ($ok) {
            return ['ok' => true, 'id' => $id !== null ? substr((string) $id, 0, 120) : null, 'error' => null, 'http' => $http];
        }
        $msg = is_array($json) ? $this->path($json, (string) $this->c['error_path']) : null;
        $detail = $msg !== null && !is_array($msg) ? (string) $msg : trim(substr(strip_tags((string) $raw), 0, 160));
        return $this->fail('Le fournisseur SMS a refusé la demande (HTTP ' . $http . ')' . ($detail !== '' ? ' : ' . $detail : '.'), $http);
    }

    private function fail(string $e, int $http): array
    {
        return ['ok' => false, 'id' => null, 'error' => substr($e, 0, 480), 'http' => $http];
    }

    private function fill($tpl, array $repl)
    {
        if (is_array($tpl)) {
            return array_map(fn($v) => $this->fill($v, $repl), $tpl);
        }
        return strtr((string) $tpl, $repl);
    }

    private function path(array $json, string $path)
    {
        foreach (explode('.', $path) as $k) {
            if ($k === '') { return null; }
            if (!is_array($json) || !array_key_exists($k, $json)) { return null; }
            $json = $json[$k];
        }
        return $json;
    }

    /** @return array{0:int,1:string,2:?string} [code HTTP, corps, erreur de transport] */
    private function http(string $method, string $url, array $headers, ?string $payload): array
    {
        $timeout = max(2, (int) $this->c['timeout']);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => min($timeout, 6), CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => (bool) $this->c['verify_ssl'], CURLOPT_SSL_VERIFYHOST => $this->c['verify_ssl'] ? 2 : 0,
            ]);
            if ($payload !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, $payload); }
            $raw = curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = $raw === false ? curl_error($ch) : null;
            curl_close($ch);
            return [$http, (string) $raw, $err];
        }
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $payload ?? '', 'timeout' => $timeout,
            'ignore_errors' => true, 'follow_location' => 0,
        ], 'ssl' => ['verify_peer' => (bool) $this->c['verify_ssl'], 'verify_peer_name' => (bool) $this->c['verify_ssl']]]);
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false) {
            return [0, '', 'connexion impossible'];
        }
        $http = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $http = (int) $m[1]; }
        }
        return [$http, $raw, null];
    }
}
