<?php
/**
 * New Order Page - Customer Panel
 */

require_once '../includes/config.php';
requireLogin();

$pageTitle = 'ثبت سفارش جدید';

$currentUser = getCurrentUser($pdo);
$customerType = $currentUser['customer_type'];
$priceField = getPriceField($customerType);
$isFirstOrder = isFirstOrder($pdo, $_SESSION['user_id']);
$walletBalance = (float)$currentUser['wallet_balance'];
$minOrderAmount = (float)getSetting($pdo, 'min_order_amount', 0);

// Get products
$stmt = $pdo->prepare("
    SELECT p.*, p.$priceField as my_price, p.price_consumer as consumer_price,
           GROUP_CONCAT(c.name SEPARATOR ', ') as category_names
    FROM products p
    LEFT JOIN product_categories pc ON p.id = pc.product_id
    LEFT JOIN categories c ON pc.category_id = c.id
    WHERE p.is_active = 1
    GROUP BY p.id
    ORDER BY p.name
");
$stmt->execute();
$products = $stmt->fetchAll();

// Get order rules
$stmt = $pdo->query("SELECT * FROM order_rules WHERE is_active = 1 ORDER BY min_amount ASC");
$allRules = $stmt->fetchAll();

// Get categories
$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();

require_once '../includes/header.php';
?>

<style>
.product-card{border:2px solid #e5e7eb;border-radius:12px;padding:15px;margin-bottom:15px;transition:all .3s;background:#fff}
.product-card:hover{border-color:var(--primary-color);box-shadow:0 5px 20px rgba(37,99,235,.1)}
.product-card.in-cart{border-color:var(--success-color);background:#f0fdf4}
.product-image{width:80px;height:80px;object-fit:cover;border-radius:8px;background:#f3f4f6}
.price-badge{background:linear-gradient(135deg,#10b981,#059669);color:#fff;padding:5px 12px;border-radius:20px;font-size:.85rem}
.consumer-price{text-decoration:line-through;color:#9ca3af;font-size:.8rem}
.order-summary{position:sticky;top:20px}
.summary-card{background:linear-gradient(135deg,#1e40af,#2563eb);color:#fff;border-radius:15px;padding:20px}
.rule-card{background:#fef3c7;border:2px solid #f59e0b;border-radius:10px;padding:15px;margin-bottom:10px;cursor:pointer;transition:all .3s}
.rule-card:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(245,158,11,.3)}
.rule-card.selected{background:#dcfce7;border-color:#10b981}
.encouragement-box{background:linear-gradient(135deg,#fef3c7,#fde68a);border-radius:12px;padding:15px;margin-bottom:15px}
.quantity-control{display:flex;align-items:center;gap:10px}
.quantity-control button{width:35px;height:35px;border-radius:50%;border:2px solid var(--primary-color);background:#fff;color:var(--primary-color);font-weight:700;transition:all .3s}
.quantity-control button:hover{background:var(--primary-color);color:#fff}
.quantity-control input{width:60px;text-align:center;border:2px solid #e5e7eb;border-radius:8px;padding:5px}
.cart-item{background:#f8fafc;border-radius:10px;padding:12px;margin-bottom:10px}
.first-order-badge{background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:#fff;padding:8px 15px;border-radius:8px;font-size:.9rem}
.benefit-tag{display:inline-block;padding:3px 10px;border-radius:15px;font-size:.75rem;margin:2px}
.benefit-discount{background:#dcfce7;color:#166534}
.benefit-check{background:#dbeafe;color:#1e40af}
.benefit-accessories{background:#fef3c7;color:#92400e}
.accessory-item{border:2px solid #e5e7eb;border-radius:10px;padding:10px;margin-bottom:10px;cursor:pointer;transition:all .3s}
.accessory-item:hover{border-color:var(--primary-color)}
.accessory-item.selected{border-color:var(--success-color);background:#f0fdf4}
.search-box{position:relative}
.search-box i{position:absolute;right:15px;top:50%;transform:translateY(-50%);color:#9ca3af}
.search-box input{padding-right:45px}
</style>

<div class="row">
<div class="col-lg-8">
<div class="card card-custom mb-4">
<div class="card-header bg-white border-0 py-3">
<div class="row align-items-center">
<div class="col-md-6"><h5 class="mb-0"><i class="bi bi-box-seam text-primary"></i> انتخاب محصولات</h5></div>
<div class="col-md-6">
<div class="row g-2">
<div class="col-7"><div class="search-box"><i class="bi bi-search"></i><input type="text" id="searchProduct" class="form-control" placeholder="جستجوی محصول..."></div></div>
<div class="col-5"><select id="filterCategory" class="form-select"><option value="">همه دسته‌ها</option><?php foreach($categories as $cat):?><option value="<?=htmlspecialchars($cat['name'])?>"><?=htmlspecialchars($cat['name'])?></option><?php endforeach;?></select></div>
</div>
</div>
</div>
</div>
<div class="card-body" style="max-height:600px;overflow-y:auto">
<div class="row">
<?php foreach($products as $product):?>
<div class="col-md-6 product-item" data-name="<?=htmlspecialchars($product['name'])?>" data-category="<?=htmlspecialchars($product['category_names']??'')?>">
<div class="product-card" id="product-<?=$product['id']?>">
<div class="d-flex gap-3">
<?php if($product['main_image_url']):?><img src="<?=htmlspecialchars($product['main_image_url'])?>" class="product-image" alt=""><?php else:?><div class="product-image d-flex align-items-center justify-content-center"><i class="bi bi-image text-muted" style="font-size:2rem"></i></div><?php endif;?>
<div class="flex-grow-1">
<h6 class="mb-1"><?=htmlspecialchars($product['name'])?></h6>
<p class="text-muted small mb-2"><?=htmlspecialchars($product['code'])?></p>
<div class="d-flex align-items-center gap-2 mb-2">
<span class="price-badge"><?=formatPrice($product['my_price'])?></span>
<?php if($product['my_price']<$product['consumer_price']):?><span class="consumer-price"><?=formatPrice($product['consumer_price'])?></span><?php endif;?>
</div>
<div class="quantity-control">
<button type="button" onclick="decreaseQty(<?=$product['id']?>)">-</button>
<input type="number" id="qty-<?=$product['id']?>" value="0" min="0" onchange="updateCart(<?=$product['id']?>,this.value)" data-product-id="<?=$product['id']?>" data-product-name="<?=htmlspecialchars($product['name'])?>" data-product-code="<?=htmlspecialchars($product['code'])?>" data-product-price="<?=$product['my_price']?>" data-consumer-price="<?=$product['consumer_price']?>">
<button type="button" onclick="increaseQty(<?=$product['id']?>)">+</button>
</div>
</div>
</div>
</div>
</div>
<?php endforeach;?>
</div>
</div>
</div>
</div>

<div class="col-lg-4">
<div class="order-summary">
<?php if($isFirstOrder):?><div class="first-order-badge mb-3 text-center"><i class="bi bi-gift"></i> اولین سفارش شما! <strong>۱۰٪ تخفیف</strong> ویژه دارید</div><?php endif;?>
<div class="encouragement-box" id="encouragementBox"><div id="encouragementContent"></div></div>
<div class="card card-custom mb-3" id="rulesSection" style="display:none"><div class="card-header bg-white border-0"><h6 class="mb-0"><i class="bi bi-gift text-warning"></i> پیشنهادات ویژه</h6><small class="text-muted">یکی را انتخاب کنید</small></div><div class="card-body" id="availableRules"></div></div>

<!-- کادر انتخاب اکسسوری (زیر قوانین) -->
<div class="card card-custom mb-3" id="accessorySection" style="display:none">
<div class="card-header bg-success text-white py-2">
<h6 class="mb-0 small"><i class="bi bi-gift"></i> انتخاب اکسسوری رایگان</h6>
</div>
<div class="card-body p-2">
<div id="accessoryContainer"></div>
</div>
</div>
<div class="card card-custom mb-3"><div class="card-header bg-white border-0"><h6 class="mb-0"><i class="bi bi-cart3 text-primary"></i> سبد خرید</h6></div><div class="card-body" id="cartItems" style="max-height:250px;overflow-y:auto"><p class="text-muted text-center">سبد خرید خالی است</p></div></div>
<div class="summary-card">
<div class="mb-3">
<div class="d-flex justify-content-between mb-2"><span>جمع کل:</span><span id="totalAmount">۰ ریال</span></div>
<div class="d-flex justify-content-between mb-2" id="discountRow" style="display:none"><span>تخفیف:</span><span id="discountAmount" class="text-warning"></span></div>
<div class="d-flex justify-content-between mb-2" id="firstOrderDiscountRow" style="display:none"><span>تخفیف اولین سفارش (۱۰٪):</span><span id="firstOrderDiscount" class="text-warning"></span></div>
<div class="d-flex justify-content-between mb-2" id="walletRow" style="display:none"><span>کسر از کیف پول:</span><span id="walletUsed" class="text-info"></span></div>
<hr style="border-color:rgba(255,255,255,.3)">
<div class="d-flex justify-content-between"><span class="fw-bold">مبلغ نهایی:</span><span id="finalAmount" class="fw-bold fs-5">۰ ریال</span></div>
</div>
<div class="mb-3" id="profitBox" style="display:none"><div class="bg-white bg-opacity-10 rounded p-2 text-center"><small>سود شما نسبت به قیمت مصرف‌کننده:</small><div class="fw-bold fs-5" id="totalProfit">۰ ریال</div></div></div>
<div class="mb-3" id="benefitsBox" style="display:none"><small class="d-block mb-2">امتیازات:</small><div id="selectedBenefits"></div></div>
<button type="button" class="btn btn-light w-100 fw-bold" id="viewInvoiceBtn" disabled onclick="showInvoice()"><i class="bi bi-receipt"></i> مشاهده و تایید فاکتور</button>
</div>
<?php if($walletBalance>0):?><div class="alert alert-info mt-3"><i class="bi bi-wallet2"></i> موجودی کیف پول: <strong><?=formatPrice($walletBalance)?></strong></div><?php endif;?>
</div>
</div>
</div>

<!-- Invoice Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title"><i class="bi bi-receipt"></i> پیش‌نمایش فاکتور</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="invoiceContent"></div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بازگشت</button>
<button type="button" class="btn btn-success btn-lg" onclick="submitOrder()"><i class="bi bi-check-circle"></i> ثبت نهایی</button>
</div>
</div>
</div>
</div>

<script>
const config = {
    minOrderAmount: <?=$minOrderAmount?>,
    isFirstOrder: <?=$isFirstOrder?'true':'false'?>,
    walletBalance: <?=$walletBalance?>,
    customerType: '<?=$customerType?>',
    allRules: <?=json_encode($allRules)?>,
    siteUrl: '<?=SITE_URL?>'
};

let cart = {};
let selectedRule = null;
let selectedAccessories = [];

function formatNumber(n) {
    return new Intl.NumberFormat('fa-IR').format(n);
}

function increaseQty(id) {
    const i = document.getElementById('qty-' + id);
    i.value = parseInt(i.value || 0) + 1;
    updateCart(id, i.value);
}

function decreaseQty(id) {
    const i = document.getElementById('qty-' + id);
    if (parseInt(i.value) > 0) {
        i.value = parseInt(i.value) - 1;
        updateCart(id, i.value);
    }
}

function updateCart(id, qty) {
    qty = parseInt(qty) || 0;
    const input = document.getElementById('qty-' + id);
    const card = document.getElementById('product-' + id);
    
    if (qty > 0) {
        cart[id] = {
            id: id,
            name: input.dataset.productName,
            code: input.dataset.productCode,
            price: parseFloat(input.dataset.productPrice),
            consumerPrice: parseFloat(input.dataset.consumerPrice),
            quantity: qty
        };
        card.classList.add('in-cart');
    } else {
        delete cart[id];
        card.classList.remove('in-cart');
    }
    calculateOrder();
}

function calculateOrder() {
    // محاسبه جمع
    let total = 0, consumerTotal = 0, count = 0;
    for (const id in cart) {
        const i = cart[id];
        total += i.price * i.quantity;
        consumerTotal += i.consumerPrice * i.quantity;
        count += i.quantity;
    }
    
    updateCartDisplay();
    
    // پیدا کردن قوانین قابل اعمال
    const applicable = config.allRules.filter(r => {
        return total >= parseFloat(r.min_amount) && total <= parseFloat(r.max_amount);
    });
    
    // اگر هیچ قانونی قابل اعمال نیست یا قانون فعلی معتبر نیست، پاک کن
    if (applicable.length === 0) {
        selectedRule = null;
        selectedAccessories = [];
    } else if (selectedRule) {
        const stillValid = applicable.some(r => String(r.id) === String(selectedRule.id));
        if (!stillValid) {
            selectedRule = null;
            selectedAccessories = [];
        }
    }
    
    updateRulesDisplay(applicable);
    updateEncouragement(total);
    
    // محاسبه تخفیف‌ها
    let discount = 0, firstDiscount = 0, wallet = 0, checkDays = 0, accValue = 0;
    let benefits = [];
    
    if (selectedRule) {
        const t = selectedRule.benefit_type;
        const v = parseFloat(selectedRule.benefit_value);
        
        if (t === 'discount') {
            discount = total * (v / 100);
            benefits.push({type: 'discount', text: v + '٪ تخفیف نقدی'});
            hideAccessorySection();
        } else if (t === 'check') {
            checkDays = v;
            benefits.push({type: 'check', text: 'پرداخت چکی ' + v + ' روزه'});
            hideAccessorySection();
        } else if (t === 'accessories') {
            accValue = v;
            const accTotal = selectedAccessories.reduce((s, a) => s + (a.price * a.quantity), 0);
            if (accTotal > 0) {
                benefits.push({type: 'accessories', text: 'اکسسوری رایگان: ' + formatNumber(accTotal) + ' ریال'});
            } else {
                benefits.push({type: 'accessories', text: 'اکسسوری رایگان تا ' + formatNumber(v) + ' ریال'});
            }
            // نمایش کادر اکسسوری اگر مخفی باشه
            const section = document.getElementById('accessorySection');
            if (section && section.style.display === 'none') {
                showAccessorySection(v);
            }
        }
    } else {
        hideAccessorySection();
    }
    
    // تخفیف اولین سفارش
    if (config.isFirstOrder && discount === 0 && total > 0) {
        firstDiscount = total * 0.10;
        benefits.push({type: 'discount', text: '۱۰٪ تخفیف اولین سفارش'});
    }
    
    let after = total - discount - firstDiscount;
    if (config.walletBalance > 0 && after > 0) {
        wallet = Math.min(config.walletBalance, after);
    }
    let final = after - wallet;
    
    // سود = قیمت مصرف‌کننده - مبلغ نهایی + ارزش اکسسوری رایگان
    const accessoryTotal = selectedAccessories.reduce((s, a) => s + (a.price * a.quantity), 0);
    let profit = consumerTotal - final + accessoryTotal;
    
    // آپدیت UI
    document.getElementById('totalAmount').textContent = formatNumber(total) + ' ریال';
    
    document.getElementById('discountRow').style.display = discount > 0 ? 'flex' : 'none';
    document.getElementById('discountAmount').textContent = discount > 0 ? '-' + formatNumber(discount) + ' ریال' : '';
    
    document.getElementById('firstOrderDiscountRow').style.display = firstDiscount > 0 ? 'flex' : 'none';
    document.getElementById('firstOrderDiscount').textContent = firstDiscount > 0 ? '-' + formatNumber(firstDiscount) + ' ریال' : '';
    
    document.getElementById('walletRow').style.display = wallet > 0 ? 'flex' : 'none';
    document.getElementById('walletUsed').textContent = wallet > 0 ? '-' + formatNumber(wallet) + ' ریال' : '';
    
    document.getElementById('finalAmount').textContent = formatNumber(final) + ' ریال';
    
    document.getElementById('profitBox').style.display = (profit > 0 && count > 0) ? 'block' : 'none';
    document.getElementById('totalProfit').textContent = formatNumber(profit) + ' ریال';
    
    document.getElementById('benefitsBox').style.display = benefits.length > 0 ? 'block' : 'none';
    document.getElementById('selectedBenefits').innerHTML = benefits.map(b => 
        '<span class="benefit-tag benefit-' + b.type + '">' + b.text + '</span>'
    ).join('');
    
    document.getElementById('viewInvoiceBtn').disabled = total < config.minOrderAmount || count === 0;
    
    window.orderData = {
        cart, totalAmount: total, totalConsumerPrice: consumerTotal,
        discountAmount: discount, firstOrderDiscount: firstDiscount,
        walletUsed: wallet, finalAmount: final, profit,
        selectedRule, checkDays, accessoriesValue: accValue,
        selectedAccessories, benefits
    };
}

function updateCartDisplay() {
    const c = document.getElementById('cartItems');
    if (!Object.keys(cart).length) {
        c.innerHTML = '<p class="text-muted text-center">سبد خرید خالی است</p>';
        return;
    }
    let h = '';
    for (const id in cart) {
        const i = cart[id];
        h += '<div class="cart-item"><div class="d-flex justify-content-between align-items-center">' +
            '<div><strong>' + i.name + '</strong><br><small class="text-muted">' + i.quantity + ' × ' + formatNumber(i.price) + '</small></div>' +
            '<div class="text-end"><strong>' + formatNumber(i.price * i.quantity) + '</strong><br>' +
            '<button class="btn btn-sm btn-link text-danger p-0" onclick="removeFromCart(' + id + ')"><i class="bi bi-trash"></i></button></div>' +
            '</div></div>';
    }
    c.innerHTML = h;
}

function removeFromCart(id) {
    document.getElementById('qty-' + id).value = 0;
    updateCart(id, 0);
}

function updateRulesDisplay(rules) {
    const s = document.getElementById('rulesSection');
    const c = document.getElementById('availableRules');
    
    if (!rules.length) {
        s.style.display = 'none';
        return;
    }
    
    s.style.display = 'block';
    let h = '';
    
    rules.forEach((r, i) => {
        const sel = selectedRule && String(selectedRule.id) === String(r.id);
        const t = r.benefit_type;
        const v = parseFloat(r.benefit_value);
        
        let b = '';
        if (t === 'discount') b = '<span class="benefit-tag benefit-discount">' + v + '٪ تخفیف</span>';
        else if (t === 'check') b = '<span class="benefit-tag benefit-check">چک ' + v + ' روزه</span>';
        else if (t === 'accessories') b = '<span class="benefit-tag benefit-accessories">اکسسوری تا ' + formatNumber(v) + ' ریال</span>';
        
        h += '<div class="rule-card ' + (sel ? 'selected' : '') + '" onclick="selectRule(' + i + ')">' +
            '<div class="d-flex align-items-center">' +
            '<input type="radio" name="rule" ' + (sel ? 'checked' : '') + ' class="me-2">' +
            '<div><strong>' + (r.name || 'پیشنهاد ' + (i + 1)) + '</strong><div class="mt-1">' + b + '</div></div>' +
            '</div></div>';
    });
    
    c.innerHTML = h;
    
    if (rules.length === 1 && !selectedRule) selectRule(0);
}

function selectRule(idx) {
    const total = Object.values(cart).reduce((s, i) => s + (i.price * i.quantity), 0);
    const rules = config.allRules.filter(r => total >= parseFloat(r.min_amount) && total <= parseFloat(r.max_amount));
    
    if (!rules[idx]) return;
    
    selectedRule = rules[idx];
    selectedAccessories = [];
    
    document.querySelectorAll('.rule-card').forEach((c, i) => {
        c.classList.toggle('selected', i === idx);
        const radio = c.querySelector('input');
        if (radio) radio.checked = (i === idx);
    });
    
    // اگر اکسسوری انتخاب شده، کادر اکسسوری رو نشون بده
    if (selectedRule.benefit_type === 'accessories') {
        showAccessorySection(parseFloat(selectedRule.benefit_value));
    } else {
        hideAccessorySection();
    }
    
    calculateOrder();
}

function updateEncouragement(total) {
    const c = document.getElementById('encouragementContent');
    
    if (total === 0) {
        c.innerHTML = '<div class="text-center"><i class="bi bi-cart-plus fs-1 text-muted"></i><p class="mt-2 mb-0">محصولات را انتخاب کنید</p></div>';
        return;
    }
    
    if (total < config.minOrderAmount) {
        const r = config.minOrderAmount - total;
        const p = (total / config.minOrderAmount) * 100;
        c.innerHTML = '<div class="text-center"><i class="bi bi-exclamation-triangle text-warning fs-4"></i>' +
            '<p class="mb-2"><strong>' + formatNumber(r) + ' ریال</strong> تا حداقل سفارش</p>' +
            '<div class="progress" style="height:10px"><div class="progress-bar bg-success" style="width:' + p + '%"></div></div></div>';
        return;
    }
    
    const next = config.allRules.find(r => parseFloat(r.min_amount) > total);
    if (next) {
        const r = parseFloat(next.min_amount) - total;
        const t = next.benefit_type;
        const v = parseFloat(next.benefit_value);
        let b = '';
        if (t === 'discount') b = v + '٪ تخفیف';
        else if (t === 'check') b = 'چک ' + v + ' روزه';
        else b = 'اکسسوری ' + formatNumber(v) + ' ریال';
        
        c.innerHTML = '<div class="text-center"><i class="bi bi-gift text-success fs-4"></i>' +
            '<p class="mb-1">' + formatNumber(r) + ' ریال دیگر بخرید:</p>' +
            '<p class="mb-0 text-success fw-bold">' + b + '</p></div>';
    } else {
        c.innerHTML = '<div class="text-center text-success"><i class="bi bi-check-circle fs-4"></i><p class="mb-0">از پیشنهادات استفاده کنید!</p></div>';
    }
}

function showAccessorySection(max) {
    window.accessoryMax = max;
    
    const section = document.getElementById('accessorySection');
    if (!section) {
        console.error('accessorySection not found');
        return;
    }
    section.style.display = 'block';
    
    const container = document.getElementById('accessoryContainer');
    if (container) {
        container.innerHTML = 
            '<div class="alert alert-warning mb-2 py-2 small">' +
            '<i class="bi bi-info-circle"></i> ' +
            'شما می‌توانید <strong class="text-primary">' + formatNumber(max) + '</strong> ریال اکسسوری انتخاب کنید. ' +
            'تا الان <strong class="text-success" id="selectedAccessoryText">۰</strong> ریال انتخاب کردید، ' +
            '<strong class="text-danger" id="remainingAccessoryText">' + formatNumber(max) + '</strong> ریال دیگر می‌توانید انتخاب کنید.' +
            '</div>' +
            '<div id="accessoryList" style="max-height:200px;overflow-y:auto"><p class="text-center small"><span class="spinner-border spinner-border-sm"></span> در حال بارگذاری...</p></div>';
    }
    
    loadAccessoryProducts(max);
}

function hideAccessorySection() {
    const section = document.getElementById('accessorySection');
    if (section) section.style.display = 'none';
    selectedAccessories = [];
}

function loadAccessoryProducts(max) {
    const list = document.getElementById('accessoryList');
    if (!list) return;
    
    list.innerHTML = '<p class="text-center small"><span class="spinner-border spinner-border-sm"></span> در حال بارگذاری...</p>';
    
    fetch(config.siteUrl + '/orders/get_accessories.php?max_amount=' + max)
        .then(r => r.json())
        .then(d => {
            if (!d.length) {
                list.innerHTML = '<p class="text-muted text-center small">محصولی یافت نشد</p>';
                return;
            }
            
            let h = '';
            d.forEach(a => {
                const existing = selectedAccessories.find(x => x.id == a.id);
                const qty = existing ? existing.quantity : 0;
                
                h += '<div class="accessory-item p-2 mb-1 ' + (qty > 0 ? 'selected' : '') + '" data-id="' + a.id + '" data-price="' + a.price + '" data-name="' + a.name + '">' +
                    '<div class="d-flex align-items-center gap-2">' +
                    (a.image ? '<img src="' + a.image + '" style="width:35px;height:35px;border-radius:5px;object-fit:cover">' : 
                    '<div style="width:35px;height:35px;background:#f3f4f6;border-radius:5px;display:flex;align-items:center;justify-content:center"><i class="bi bi-gift small"></i></div>') +
                    '<div class="flex-grow-1">' +
                    '<div class="small fw-bold">' + a.name + '</div>' +
                    '<div class="text-success" style="font-size:11px">' + formatNumber(a.price) + ' ریال</div>' +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1">' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="changeAccessoryQty(' + a.id + ', -1)" style="width:24px;height:24px;padding:0;font-size:12px">-</button>' +
                    '<input type="number" id="acc-qty-' + a.id + '" value="' + qty + '" min="0" class="form-control form-control-sm text-center" style="width:40px;height:24px;font-size:12px;padding:2px" onchange="setAccessoryQty(' + a.id + ', this.value)">' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="changeAccessoryQty(' + a.id + ', 1)" style="width:24px;height:24px;padding:0;font-size:12px">+</button>' +
                    '</div>' +
                    '</div></div>';
            });
            list.innerHTML = h;
            
            updateAccessoryDisplay();
        })
        .catch(e => {
            list.innerHTML = '<p class="text-danger text-center small">خطا در بارگذاری</p>';
        });
}

function changeAccessoryQty(id, delta) {
    const input = document.getElementById('acc-qty-' + id);
    let newQty = parseInt(input.value || 0) + delta;
    if (newQty < 0) newQty = 0;
    setAccessoryQty(id, newQty);
}

function setAccessoryQty(id, qty) {
    qty = parseInt(qty) || 0;
    const input = document.getElementById('acc-qty-' + id);
    const item = input.closest('.accessory-item');
    const price = parseFloat(item.dataset.price);
    const name = item.dataset.name;
    const max = window.accessoryMax || 0;
    
    // حذف این محصول از لیست
    selectedAccessories = selectedAccessories.filter(a => a.id != id);
    
    // محاسبه مجموع فعلی (بدون این محصول)
    const currentTotal = selectedAccessories.reduce((s, a) => s + (a.price * a.quantity), 0);
    
    // محاسبه حداکثر تعداد مجاز برای این محصول
    const maxQty = Math.floor((max - currentTotal) / price);
    
    if (qty > maxQty) {
        qty = maxQty;
        if (qty <= 0) {
            alert('سقف مجاز اکسسوری پر شده است');
            qty = 0;
        }
    }
    
    input.value = qty;
    
    if (qty > 0) {
        selectedAccessories.push({id: parseInt(id), price: price, name: name, quantity: qty});
        item.classList.add('selected');
    } else {
        item.classList.remove('selected');
    }
    
    updateAccessoryDisplay();
    calculateOrder();
}

function updateAccessoryDisplay() {
    const max = window.accessoryMax || 0;
    const total = selectedAccessories.reduce((s, a) => s + (a.price * a.quantity), 0);
    const remaining = max - total;
    
    const selectedEl = document.getElementById('selectedAccessoryText');
    const remainingEl = document.getElementById('remainingAccessoryText');
    
    if (selectedEl) selectedEl.textContent = formatNumber(total);
    if (remainingEl) remainingEl.textContent = formatNumber(remaining);
}

function showInvoice() {
    const d = window.orderData;
    
    let items = '';
    for (const id in d.cart) {
        const i = d.cart[id];
        items += '<tr><td>' + i.name + '</td><td class="text-center">' + i.code + '</td>' +
            '<td class="text-center">' + i.quantity + '</td><td class="text-center">' + formatNumber(i.price) + '</td>' +
            '<td class="text-center">' + formatNumber(i.consumerPrice) + '</td><td class="text-center">' + formatNumber(i.price * i.quantity) + '</td></tr>';
    }
    
    let acc = '';
    if (d.selectedAccessories.length) {
        acc = '<tr class="table-success"><td colspan="6"><strong>اکسسوری رایگان:</strong></td></tr>';
        d.selectedAccessories.forEach(a => {
            acc += '<tr class="table-success"><td>' + a.name + '</td><td>-</td><td class="text-center">' + a.quantity + '</td>' +
                '<td class="text-center text-success">رایگان</td><td class="text-center">' + formatNumber(a.price) + '</td><td class="text-center">' + formatNumber(a.price * a.quantity) + '</td></tr>';
        });
    }
    
    let benefits = d.benefits.map(b => 
        '<span class="badge bg-' + (b.type === 'discount' ? 'success' : (b.type === 'check' ? 'primary' : 'warning')) + ' me-1">' + b.text + '</span>'
    ).join('');
    
    let discountLabel = d.selectedRule ? 'تخفیف برای سفارش بالای ' + formatNumber(d.selectedRule.min_amount) + ' ریال' : 'تخفیف';
    
    let summary = '<tr><td>جمع کل:</td><td>' + formatNumber(d.totalAmount) + ' ریال</td></tr>';
    if (d.discountAmount > 0) {
        summary += '<tr class="text-success"><td>' + discountLabel + ':</td><td>-' + formatNumber(d.discountAmount) + ' ریال</td></tr>';
    }
    if (d.firstOrderDiscount > 0) {
        summary += '<tr class="text-success"><td>تخفیف اولین سفارش:</td><td>-' + formatNumber(d.firstOrderDiscount) + ' ریال</td></tr>';
    }
    if (d.walletUsed > 0) {
        summary += '<tr class="text-info"><td>کیف پول:</td><td>-' + formatNumber(d.walletUsed) + ' ریال</td></tr>';
    }
    summary += '<tr class="table-primary fw-bold"><td>مبلغ نهایی:</td><td>' + formatNumber(d.finalAmount) + ' ریال</td></tr>';
    summary += '<tr class="table-success"><td>سود شما:</td><td>' + formatNumber(d.profit) + ' ریال</td></tr>';
    
    document.getElementById('invoiceContent').innerHTML = 
        '<div class="table-responsive"><table class="table table-bordered"><thead class="table-light">' +
        '<tr><th>محصول</th><th class="text-center">کد</th><th class="text-center">تعداد</th>' +
        '<th class="text-center">قیمت شما</th><th class="text-center">قیمت مصرف‌کننده</th><th class="text-center">جمع</th></tr></thead>' +
        '<tbody>' + items + acc + '</tbody></table></div>' +
        '<div class="row mt-4"><div class="col-md-6">' + (benefits ? '<h6>امتیازات:</h6><div>' + benefits + '</div>' : '') + '</div>' +
        '<div class="col-md-6"><table class="table table-sm">' + summary + '</table></div></div>';
    
    new bootstrap.Modal(document.getElementById('invoiceModal')).show();
}

function submitOrder() {
    const d = window.orderData;
    const btn = document.querySelector('#invoiceModal .btn-success');
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> در حال ثبت...';
    
    const payload = {
        items: Object.values(d.cart),
        total_amount: d.totalAmount,
        total_consumer_price: d.totalConsumerPrice,
        discount_amount: d.discountAmount,
        first_order_discount: d.firstOrderDiscount,
        wallet_used: d.walletUsed,
        final_amount: d.finalAmount,
        profit_vs_consumer: d.profit,
        applied_rule_id: d.selectedRule ? d.selectedRule.id : null,
        selected_benefit: d.selectedRule ? d.selectedRule.benefit_type : null,
        payment_method: d.checkDays > 0 ? 'check' : 'cash',
        check_days: d.checkDays,
        accessories_value: d.selectedAccessories.reduce((s, a) => s + (a.price * a.quantity), 0),
        accessories: d.selectedAccessories
    };
    
    fetch(config.siteUrl + '/orders/submit_order.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            alert('سفارش با موفقیت ثبت شد!\nشماره سفارش: ' + res.order_number);
            window.location.href = config.siteUrl + '/orders/view_order.php?id=' + res.order_id;
        } else {
            alert('خطا: ' + res.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> ثبت نهایی';
        }
    })
    .catch(e => {
        alert('خطا در ارسال');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle"></i> ثبت نهایی';
    });
}

// Search & Filter
document.getElementById('searchProduct').addEventListener('input', filterProducts);
document.getElementById('filterCategory').addEventListener('change', filterProducts);

function filterProducts() {
    const s = document.getElementById('searchProduct').value.toLowerCase();
    const c = document.getElementById('filterCategory').value.toLowerCase();
    
    document.querySelectorAll('.product-item').forEach(i => {
        const n = i.dataset.name.toLowerCase();
        const cat = (i.dataset.category || '').toLowerCase();
        i.style.display = (!s || n.includes(s)) && (!c || cat.includes(c)) ? '' : 'none';
    });
}

// Init
document.addEventListener('DOMContentLoaded', calculateOrder);
</script>

<?php require_once '../includes/footer.php'; ?>
