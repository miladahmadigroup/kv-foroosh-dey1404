<?php
// admin/wallet_rules/delete.php
require_once '../../config/config.php';

// بررسی دسترسی
check_permission('admin');

// بررسی متد درخواست
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$walletRule = new WalletRule($db);
$rule_id = isset($_POST['rule_id']) ? (int)$_POST['rule_id'] : 0;

$response = ['success' => false, 'message' => ''];

if (!$rule_id) {
    $response['message'] = 'شناسه قانون نامعتبر است.';
} else {
    // بررسی وجود قانون
    $rule_data = $walletRule->getById($rule_id);
    if (!$rule_data) {
        $response['message'] = 'قانون یافت نشد.';
    } else {
        // بررسی استفاده قانون در تراکنش‌های کیف پول
        try {
            $query = "SELECT COUNT(*) as count FROM wallet_transactions WHERE rule_id = :rule_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':rule_id', $rule_id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] > 0) {
                $response['message'] = "نمی‌توان این قانون را حذف کرد. {$result['count']} تراکنش کیف پول از این قانون استفاده کرده است.";
            } else {
                if ($walletRule->delete($rule_id)) {
                    $response['success'] = true;
                    $response['message'] = 'قانون کیف پول با موفقیت حذف شد.';
                } else {
                    $response['message'] = 'خطا در حذف قانون کیف پول.';
                }
            }
        } catch (PDOException $e) {
            $response['message'] = 'خطا در بررسی وابستگی‌های قانون.';
        }
    }
}

// بازگشت JSON برای AJAX یا هدایت برای درخواست معمولی
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    if ($response['success']) {
        $_SESSION['success_message'] = $response['message'];
    } else {
        $_SESSION['error_message'] = $response['message'];
    }
    redirect('index.php');
}
?>