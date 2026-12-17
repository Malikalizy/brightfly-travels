<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();

$format = bf_get('format', 'xlsx') === 'csv' ? 'csv' : 'xlsx';
$q = bf_get('q');
$type = bf_get('type');
$status = bf_get('status');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR destination LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($type, ['signup', 'quote', 'contact'], true)) {
    $where[] = 'type = ?';
    $params[] = $type;
}
if (in_array($status, ['new', 'contacted', 'booked', 'closed'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

$sql = 'SELECT * FROM leads' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 5000';
$leads = DB::all($sql, $params);

$headers = bf_sheet_columns();
$rows = array_map('bf_lead_row', $leads);
$stamp = date('Y-m-d');

bf_log((int) $admin['id'], 'export', strtoupper($format) . ' download of ' . count($rows) . ' lead(s)');

if ($format === 'csv') {
    bf_send_csv('brightfly-signups-' . $stamp . '.csv', $headers, $rows);
}
bf_send_xlsx('brightfly-signups-' . $stamp . '.xlsx', $headers, $rows, 'Signups');
