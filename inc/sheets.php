<?php
declare(strict_types=1);

/**
 * Google Sheets sync.
 *
 * Two supported modes, both configured from the admin panel:
 *  - webhook          : an Apps Script Web App URL receives one JSON row per signup.
 *  - service_account  : a Google service-account JSON key writes with the Sheets API.
 */
function bf_sheet_columns(): array
{
    return ['Date', 'Type', 'Name', 'Email', 'Phone', 'City', 'Destination', 'Trip type', 'Travel date', 'Travellers', 'Budget', 'Message', 'Status'];
}

function bf_lead_row(array $lead): array
{
    return [
        date('Y-m-d H:i', strtotime((string) $lead['created_at'] . ' UTC')),
        ucfirst((string) $lead['type']),
        (string) $lead['name'],
        (string) $lead['email'],
        (string) $lead['phone'],
        (string) $lead['city'],
        (string) $lead['destination'],
        (string) $lead['trip_type'],
        (string) $lead['travel_date'],
        (string) $lead['travellers'],
        (string) $lead['budget'],
        (string) $lead['message'],
        ucfirst((string) $lead['status']),
    ];
}

function bf_sheet_mode(): string
{
    return bf_setting('sheet_mode', 'off');
}

function bf_sheet_ready(): bool
{
    $mode = bf_sheet_mode();
    if ($mode === 'webhook') {
        return bf_setting('sheet_webhook_url') !== '';
    }
    if ($mode === 'service_account') {
        return bf_setting('sheet_id') !== '' && bf_sa_credentials() !== null;
    }
    return false;
}

function bf_sa_path(): string
{
    return rtrim(bf_config('data_dir'), '/') . '/google-service-account.json';
}

function bf_sa_credentials(): ?array
{
    $env = getenv('GOOGLE_SERVICE_ACCOUNT_JSON');
    if ($env) {
        $data = json_decode($env, true);
        if (is_array($data) && !empty($data['client_email'])) {
            return $data;
        }
    }
    $path = bf_sa_path();
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) && !empty($data['client_email']) ? $data : null;
}

function bf_http_json(string $url, ?array $payload, array $headers = [], int $timeout = 20): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_USERAGENT => 'BrightFly/1.0',
    ];
    if ($payload !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'body' => '', 'error' => $error ?: 'Network error'];
    }
    return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => (string) $body, 'error' => ''];
}

function bf_b64url(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/** Returns a cached OAuth access token for the service account. */
function bf_google_token(bool $refresh = false): array
{
    $sa = bf_sa_credentials();
    if (!$sa) {
        return ['ok' => false, 'error' => 'Service account key not uploaded.'];
    }
    $cacheFile = rtrim(bf_config('data_dir'), '/') . '/google-token.json';
    if (!$refresh && is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && ($cached['expires'] ?? 0) > time() + 60 && !empty($cached['token'])) {
            return ['ok' => true, 'token' => $cached['token']];
        }
    }
    if (empty($sa['private_key']) || empty($sa['client_email'])) {
        return ['ok' => false, 'error' => 'Service account key is missing client_email or private_key.'];
    }

    $now = time();
    $claims = [
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/spreadsheets',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ];
    $jwt = bf_b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
        . '.' . bf_b64url(json_encode($claims));
    $signature = '';
    if (!openssl_sign($jwt, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256)) {
        return ['ok' => false, 'error' => 'Could not sign the Google request. Check the private key.'];
    }
    $assertion = $jwt . '.' . bf_b64url($signature);

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $json = json_decode((string) $body, true);
    if ($status !== 200 || empty($json['access_token'])) {
        $msg = $json['error_description'] ?? $json['error'] ?? 'Google rejected the service account.';
        return ['ok' => false, 'error' => (string) $msg];
    }
    @file_put_contents($cacheFile, json_encode([
        'token' => $json['access_token'],
        'expires' => time() + (int) ($json['expires_in'] ?? 3600),
    ]), LOCK_EX);
    @chmod($cacheFile, 0600);
    return ['ok' => true, 'token' => $json['access_token']];
}

function bf_sheet_range(): string
{
    $tab = bf_setting('sheet_tab', 'Leads');
    $tab = str_replace("'", '', $tab);
    return "'" . $tab . "'!A1";
}

/** Creates the header row when the target sheet/tab is empty. */
function bf_sheet_ensure_header(): array
{
    if (bf_sheet_mode() !== 'service_account') {
        return ['ok' => true];
    }
    $token = bf_google_token();
    if (!$token['ok']) {
        return $token;
    }
    $id = bf_setting('sheet_id');
    $range = bf_sheet_range();
    $check = bf_http_json(
        "https://sheets.googleapis.com/v4/spreadsheets/{$id}/values/" . rawurlencode($range) . "?majorDimension=ROWS",
        null,
        ['Authorization: Bearer ' . $token['token']]
    );
    if (!$check['ok']) {
        return ['ok' => false, 'error' => 'Cannot open the spreadsheet: ' . bf_excerpt($check['body'], 180)];
    }
    $data = json_decode($check['body'], true);
    if (!empty($data['values'])) {
        return ['ok' => true];
    }
    $write = bf_http_json(
        "https://sheets.googleapis.com/v4/spreadsheets/{$id}/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED",
        ['values' => [bf_sheet_columns()]],
        ['Authorization: Bearer ' . $token['token']],
        20
    );
    if (!$write['ok']) {
        // PUT is required for a write to a specific range.
        $ch = curl_init("https://sheets.googleapis.com/v4/spreadsheets/{$id}/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => json_encode(['values' => [bf_sheet_columns()]]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token['token']],
            CURLOPT_TIMEOUT => 20,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($status < 200 || $status >= 300) {
            return ['ok' => false, 'error' => 'Could not write the header row: ' . bf_excerpt((string) $body, 180)];
        }
    }
    return ['ok' => true];
}

/** Appends one lead to the configured Google Sheet. */
function bf_sheet_append(array $lead): array
{
    if (!bf_sheet_ready()) {
        return ['ok' => false, 'skipped' => true, 'error' => 'Google Sheets is not configured yet.'];
    }
    $row = bf_lead_row($lead);

    if (bf_sheet_mode() === 'webhook') {
        $res = bf_http_json(bf_setting('sheet_webhook_url'), [
            'secret' => bf_setting('sheet_webhook_secret'),
            'columns' => bf_sheet_columns(),
            'values' => $row,
        ], [], 20);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Webhook returned HTTP ' . $res['status'] . '. ' . bf_excerpt($res['body'], 160)];
        }
        return ['ok' => true];
    }

    bf_sheet_ensure_header();
    $token = bf_google_token();
    if (!$token['ok']) {
        return ['ok' => false, 'error' => $token['error']];
    }
    $id = bf_setting('sheet_id');
    $range = rawurlencode(bf_sheet_range());
    $res = bf_http_json(
        "https://sheets.googleapis.com/v4/spreadsheets/{$id}/values/{$range}:append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS",
        ['values' => [$row]],
        ['Authorization: Bearer ' . $token['token']],
        25
    );
    if (!$res['ok']) {
        return ['ok' => false, 'error' => 'Google Sheets error: ' . bf_excerpt($res['body'], 200)];
    }
    return ['ok' => true];
}

/** Pushes every lead that has not reached the sheet yet. */
function bf_sheet_sync_all(): array
{
    $leads = DB::all('SELECT * FROM leads WHERE sheet_synced = 0 ORDER BY id ASC LIMIT 500');
    $sent = 0;
    $failed = 0;
    $lastError = '';
    foreach ($leads as $lead) {
        $res = bf_sheet_append($lead);
        if ($res['ok']) {
            DB::q('UPDATE leads SET sheet_synced = 1 WHERE id = ?', [$lead['id']]);
            $sent++;
        } else {
            $failed++;
            $lastError = $res['error'] ?? 'Unknown error';
            if (!empty($res['skipped'])) {
                break;
            }
        }
    }
    bf_set_setting('sheet_last_sync', bf_now());
    return ['ok' => $failed === 0, 'sent' => $sent, 'failed' => $failed, 'error' => $lastError];
}

function bf_sheet_test(): array
{
    if (!bf_sheet_ready()) {
        return ['ok' => false, 'error' => 'Choose a sync method and fill in its details first.'];
    }
    if (bf_sheet_mode() === 'webhook') {
        $res = bf_http_json(bf_setting('sheet_webhook_url'), [
            'secret' => bf_setting('sheet_webhook_secret'),
            'columns' => bf_sheet_columns(),
            'values' => ['connection test', 'Test', 'BrightFly', 'test@example.com', '', '', '', '', '', '', '', 'Connection test from the admin panel', 'new'],
        ], [], 20);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Webhook returned HTTP ' . $res['status'] . '. ' . bf_excerpt($res['body'], 200)];
        }
        return ['ok' => true, 'message' => 'Webhook accepted the test row. Check your Google Sheet.'];
    }
    $header = bf_sheet_ensure_header();
    if (!$header['ok']) {
        return $header;
    }
    $res = bf_sheet_append([
        'created_at' => bf_now(), 'type' => 'test', 'name' => 'BrightFly connection test',
        'email' => 'test@example.com', 'phone' => '', 'city' => '', 'destination' => '',
        'trip_type' => '', 'travel_date' => '', 'travellers' => '', 'budget' => '',
        'message' => 'Delete this row if you see it.', 'status' => 'new',
    ]);
    if (!$res['ok']) {
        return $res;
    }
    return ['ok' => true, 'message' => 'Test row written. Open your sheet to confirm.'];
}
