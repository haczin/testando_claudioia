<?php
require_once 'includes/db.php';
$data = json_decode(file_get_contents('php://input'), true);
if (is_array($data)) {
    $_SESSION['cart'] = [];
    foreach ($data as $item) {
        $_SESSION['cart'][$item['id']] = $item;
    }
}
echo json_encode(['ok'=>true]);
