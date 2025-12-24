<?php
/**
 * Customer Panel Configuration
 * سازگار با ساختار دیتابیس فعلی
 */

session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'kian_varna_db3');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_URL', '/kv-foroosh/customer');
define('ADMIN_URL', '/kv-foroosh/admin');

// PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die('خطا در اتصال به دیتابیس');
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['customer_type']);
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

// Get current user data
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Get setting value
function getSetting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

// Format price (Rial)
function formatPrice($amount) {
    return number_format($amount, 0, '', ',') . ' ریال';
}

// Get user's wallet balance (from users table)
function getWalletBalance($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? (float)$result['wallet_balance'] : 0;
}

// Check if this is user's first order
function isFirstOrder($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status != 'cancelled'");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'] == 0;
}

// Get price field based on customer type
function getPriceField($customerType) {
    $fields = [
        'representative' => 'price_representative',
        'partner' => 'price_partner',
        'expert' => 'price_expert',
        'consumer' => 'price_consumer'
    ];
    return $fields[$customerType] ?? 'price_consumer';
}

// Get applicable order rules for an amount
function getApplicableRules($pdo, $amount) {
    $stmt = $pdo->prepare("
        SELECT * FROM order_rules 
        WHERE is_active = 1 
        AND min_amount <= ? 
        AND max_amount >= ?
        ORDER BY min_amount ASC
    ");
    $stmt->execute([$amount, $amount]);
    return $stmt->fetchAll();
}

// Get next rule threshold (for encouragement)
function getNextRuleThreshold($pdo, $currentAmount) {
    $stmt = $pdo->prepare("
        SELECT * FROM order_rules 
        WHERE is_active = 1 
        AND min_amount > ?
        ORDER BY min_amount ASC
        LIMIT 1
    ");
    $stmt->execute([$currentAmount]);
    return $stmt->fetch();
}

// Generate next order number (without separate transaction)
function generateOrderNumber($pdo) {
    try {
        $stmt = $pdo->query("SELECT last_order_number FROM order_sequence FOR UPDATE");
        $row = $stmt->fetch();
        $nextNumber = ($row ? $row['last_order_number'] : 0) + 1;
        
        $pdo->prepare("UPDATE order_sequence SET last_order_number = ?")->execute([$nextNumber]);
        
        return 'ORD-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    } catch (Exception $e) {
        return 'ORD-' . time();
    }
}

// Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Customer type labels
function getCustomerTypeLabel($type) {
    $labels = [
        'representative' => 'نماینده',
        'partner' => 'همکار',
        'expert' => 'کارشناس',
        'consumer' => 'مصرف‌کننده'
    ];
    return $labels[$type] ?? $type;
}

// Benefit type labels
function getBenefitTypeLabel($type) {
    $labels = [
        'discount' => 'تخفیف نقدی',
        'check' => 'پرداخت چکی',
        'accessories' => 'اکسسوری رایگان'
    ];
    return $labels[$type] ?? $type;
}
