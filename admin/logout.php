<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
bf_require_admin();
bf_log((int) (bf_auth_user()['id'] ?? 0), 'logout', 'Signed out');
bf_logout();
bf_flash('You are signed out.', 'info');
bf_redirect('admin/');
