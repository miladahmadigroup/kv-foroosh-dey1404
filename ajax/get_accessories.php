<?php
// ajax/get_accessories.php
require_once '../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'لطفاً وارد شوید']);
    exit;
}

try {
    $product = new Product($db);
    $category = new Category($db);
    $customer_type = get_customer_type();

    // دریافت دسته‌بندی اکسسوری
    $accessory_category = $category->getByName('اکسسوری');
    
    if (!$accessory_category) {
        // اگر دسته‌بندی اکسسوری وجود ندارد، همه محصولات را به عنوان اکسسوری در نظر بگیر
        $accessories = $product->getAll();
    } else {
        // دریافت محصولات دسته‌بندی اکسسوری
        $accessories = $product->getByCategory($accessory_category['id']);
    }

    // فیلتر و آماده‌سازی محصولات
    $accessory_products = [];
    
    foreach ($accessories as $accessory) {
        if (!$accessory['is_active']) {
            continue;
        }

        $price = $product->getPrice($accessory['id'], $customer_type);
        
        // فقط محصولاتی که قیمت دارند
        if ($price <= 0) {
            continue;
        }

        $accessory_products[] = [
            'id' => $accessory['id'],
            'name' => $accessory['name'],
            'code' => $accessory['code'],
            'description' => $accessory['description'],
            'main_image_url' => $accessory['main_image_url'],
            'price' => $price,
            'category_name' => $accessory['category_name'] ?? 'اکسسوری'
        ];
    }

    // مرتب‌سازی بر اساس قیمت (ارزان به گران)
    usort($accessory_products, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });

    $response = [
        'success' => true,
        'products' => $accessory_products,
        'total_count' => count($accessory_products)
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("خطا در دریافت محصولات اکسسوری: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'خطا در دریافت محصولات اکسسوری'
    ]);
}
?>