<?php
declare(strict_types=1);

require dirname(__DIR__) . '/inc/bootstrap.php';

function bf_wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json')
        || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || ($_SERVER['CONTENT_TYPE'] ?? '') === 'application/json';
}

function bf_form_fail(string $message, int $status = 422): void
{
    if (bf_wants_json()) {
        bf_json(['ok' => false, 'error' => $message], $status);
    }
    $_SESSION['form_error'] = $message;
    $_SESSION['form_old'] = $_POST;
    bf_redirect($_SERVER['HTTP_REFERER'] ?? 'quote');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    bf_json(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
    bf_form_fail('Your session expired. Please refresh the page and try again.', 419);
}

// Bot traps: hidden field filled, or form submitted implausibly fast.
if (trim((string) ($_POST['company'] ?? '')) !== '') {
    bf_json(['ok' => true, 'message' => 'Thank you.', 'redirect' => bf_url('thank-you')]);
}
$started = (int) ($_POST['form_started'] ?? 0);
if ($started > 0 && time() - $started < 2) {
    bf_form_fail('Please take a moment to check your details, then submit again.');
}

if (bf_rate_limited('lead-' . bf_ip(), (int) bf_config('signup_rate_limit', 5), 60)) {
    bf_form_fail('You have sent several requests already. Please call us instead so we can help faster.', 429);
}

$type = strtolower(bf_post('type', 'quote'));
if (!in_array($type, ['quote', 'signup', 'contact'], true)) {
    $type = 'quote';
}

$name = bf_post('name');
$email = mb_strtolower(bf_post('email'));
$phone = bf_post('phone');
$consent = bf_post('consent') !== '';

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    $errors[] = 'Please enter your full name.';
}
if (!bf_valid_email($email) || mb_strlen($email) > 160) {
    $errors[] = 'Please enter a valid email address.';
}
if ($type !== 'contact' && mb_strlen(preg_replace('/\D/', '', $phone) ?? '') < 6) {
    $errors[] = 'Please enter a phone number we can reach you on.';
}
if (!$consent) {
    $errors[] = 'Please tick the consent box so we can contact you.';
}
if ($errors) {
    bf_form_fail(implode(' ', $errors));
}

$data = [
    'type' => $type,
    'name' => mb_substr($name, 0, 120),
    'email' => mb_substr($email, 0, 160),
    'phone' => mb_substr($phone, 0, 40),
    'city' => mb_substr(bf_post('city'), 0, 120),
    'destination' => mb_substr(bf_post('destination'), 0, 120),
    'trip_type' => mb_substr(bf_post('trip_type'), 0, 40),
    'travel_date' => mb_substr(bf_post('travel_date'), 0, 40),
    'travellers' => mb_substr(bf_post('travellers'), 0, 40),
    'budget' => mb_substr(bf_post('budget'), 0, 40),
    'message' => mb_substr(bf_post('message'), 0, 4000),
    'passport' => bf_config('collect_passport', false) ? mb_substr(bf_post('passport'), 0, 40) : '',
    'status' => 'new',
    'source' => 'website',
    'ip' => bf_ip(),
    'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
    'created_at' => bf_now(),
];

$id = DB::insert('leads', $data);
$data['id'] = $id;

$sheet = ['ok' => false, 'skipped' => true];
if (bf_sheet_ready()) {
    try {
        $sheet = bf_sheet_append($data);
    } catch (Throwable $e) {
        $sheet = ['ok' => false, 'error' => $e->getMessage()];
    }
    if (!empty($sheet['ok'])) {
        DB::q('UPDATE leads SET sheet_synced = 1 WHERE id = ?', [$id]);
    } else {
        bf_log(null, 'sheet_error', 'Lead #' . $id . ': ' . ($sheet['error'] ?? 'unknown'));
    }
}

if (bf_wants_json()) {
    bf_json([
        'ok' => true,
        'message' => 'Thank you — your details are with our team.',
        'redirect' => bf_url('thank-you'),
        'sheet' => !empty($sheet['ok']) ? 'synced' : 'queued',
    ]);
}

bf_redirect('thank-you');
