<?php

require_once __DIR__ . '/config/config.php';

$key = $_GET['key'] ?? '';

if (!hash_equals(ADMIN_SECRET, (string)$key)) {
    http_response_code(404);
    exit('Page not found.');
}

unset($_SESSION['is_admin']);

session_regenerate_id(true);

header('Location: admin/index.php?key=' . urlencode(ADMIN_SECRET));
exit;
