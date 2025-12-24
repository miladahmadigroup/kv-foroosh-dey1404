<?php
// ajax/get_order_benefits.php
require_once '../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'لطفاً وارد شوید']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد نامعتبر']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['amount'])) {
    echo json_encode(['success' => false, 'message' => 'مبلغ سفارش مشخص نشده']);
    exit;
}

try {
    $amount = floatval($input['amount']);
    $user_id = $_SESSION['user_id'];
    $customer_type = get_customer_type();

    $orderRule = new OrderRule($db);
    $order = new Order($db);

    // دریافت قانون قابل اعمال
    $applicable_rule = $orderRule->getApplicableRule($amount);
    
    $benefits = [];
    $next_rule = null;

    if ($applicable_rule) {
        // تولید فهرست امتیازات قابل انتخاب
        $benefits = generateBenefitOptions($applicable_rule, $user_id, $order);
    }

    // دریافت قانون بعدی برای تشویق
    $next_rule = $orderRule->getNextRule($amount);

    $response = [
        'success' => true,
        'benefits' => $benefits,
        'rule' => $applicable_rule,
        'next_rule' => $next_rule,
        'current_amount' => $amount
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("خطا در دریافت امتیازات سفارش: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'خطا در دریافت امتیازات'
    ]);
}

/**
 * تولید گزینه‌های امتیاز بر اساس نوع قانون
 */
function generateBenefitOptions($rule, $user_id, $order) {
    $benefits = [];
    $is_first_order = $order->isFirstOrder($user_id);

    switch ($rule['benefit_type']) {
        case 'discount':
            // اگر اولین سفارش است، تخفیف 10 درصد را نمایش نده
            if (!$is_first_order) {
                $benefits[] = [
                    'type' => 'discount',
                    'title' => $rule['benefit_value'] . '% تخفیف نقدی',
                    'description' => 'دریافت ' . $rule['benefit_value'] . ' درصد تخفیف برای پرداخت نقدی'
                ];
            }
            break;

        case 'check':
            $benefits[] = [
                'type' => 'check',
                'title' => 'پرداخت چکی ' . $rule['benefit_value'] . ' روزه',
                'description' => 'امکان پرداخت با چک ' . $rule['benefit_value'] . ' روزه'
            ];
            
            // اگر اولین سفارش نیست، گزینه تخفیف نقدی هم اضافه کن
            if (!$is_first_order) {
                $benefits[] = [
                    'type' => 'discount',
                    'title' => '10% تخفیف نقدی',
                    'description' => 'دریافت 10 درصد تخفیف برای پرداخت نقدی (بجای چک)'
                ];
            }
            break;

        case 'accessories':
            $benefits[] = [
                'type' => 'accessories',
                'title' => 'اکسسوری رایگان تا ' . format_price($rule['benefit_value']),
                'description' => 'انتخاب محصولات اکسسوری به ارزش حداکثر ' . format_price($rule['benefit_value'])
            ];
            
            // گزینه‌های اضافی
            if (!$is_first_order) {
                $benefits[] = [
                    'type' => 'discount',
                    'title' => '8% تخفیف نقدی',
                    'description' => 'دریافت 8 درصد تخفیف نقدی (بجای اکسسوری)'
                ];
            }
            break;
    }

    // اضافه کردن تخفیف اولین سفارش در صورت لزوم
    if ($is_first_order) {
        array_unshift($benefits, [
            'type' => 'first_order_discount',
            'title' => '10% تخفیف اولین سفارش',
            'description' => 'تخفیف ویژه 10 درصدی برای اولین خرید شما'
        ]);
    }

    return $benefits;
}
?>