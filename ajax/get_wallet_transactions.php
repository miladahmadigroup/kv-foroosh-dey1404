<?php
// ajax/get_wallet_transactions.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in() || get_user_role() != 'customer') {
    echo json_encode(['success' => false, 'message' => 'دسترسی غیرمجاز']);
    exit;
}

$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 20;

try {
    $wallet = new Wallet($db);
    $transactions = $wallet->getTransactions($_SESSION['user_id'], $limit, $offset);
    
    echo json_encode([
        'success' => true,
        'transactions' => $transactions
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت تراکنش‌ها'
    ]);
}
?>