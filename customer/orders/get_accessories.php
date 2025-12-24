<?php
/**
 * Get Accessory Products API
 * سازگار با ساختار دیتابیس فعلی
 */

require_once '../includes/config.php';
requireLogin();

header('Content-Type: application/json');

$maxAmount = isset($_GET['max_amount']) ? (float)$_GET['max_amount'] : 0;
$priceField = getPriceField($_SESSION['customer_type']);

if ($maxAmount <= 0) {
    echo json_encode([]);
    exit;
}

// اول سعی کن از دسته اکسسوری بگیری
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.code, p.main_image_url as image, p.$priceField as price
    FROM products p
    INNER JOIN product_categories pc ON p.id = pc.product_id
    INNER JOIN categories c ON pc.category_id = c.id
    WHERE (c.name LIKE '%اکسسوری%' OR c.name LIKE '%accessory%' OR c.name LIKE '%Accessory%' OR c.name LIKE '%لوازم%')
    AND p.is_active = 1
    AND p.$priceField <= ?
    AND p.$priceField > 0
    ORDER BY p.$priceField ASC
");
$stmt->execute([$maxAmount]);
$products = $stmt->fetchAll();

// اگه خالی بود، همه محصولات در محدوده قیمت رو بگیر
if (empty($products)) {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.code, p.main_image_url as image, p.$priceField as price
        FROM products p
        WHERE p.is_active = 1
        AND p.$priceField <= ?
        AND p.$priceField > 0
        ORDER BY p.$priceField ASC
        LIMIT 20
    ");
    $stmt->execute([$maxAmount]);
    $products = $stmt->fetchAll();
}

echo json_encode($products);
