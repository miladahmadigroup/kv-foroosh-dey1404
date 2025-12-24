// order-scripts.js - اسکریپت‌های مخصوص صفحه سفارش

// متغیرهای سراسری
let orderItems = {};
let selectedBenefit = null;
let selectedAccessories = {};
let currentRule = null;
let walletUsed = 0;

// تنظیمات
const minOrderAmount = parseFloat(document.querySelector('[data-min-order]')?.dataset.minOrder) || 150000000;
const walletBalance = parseFloat(document.querySelector('[data-wallet-balance]')?.dataset.walletBalance) || 0;

document.addEventListener('DOMContentLoaded', function() {
    initializeOrderTable();
    setupEventListeners();
    updateOrderTotal();
});

// راه‌اندازی اولیه جدول
function initializeOrderTable() {
    const quantityInputs = document.querySelectorAll('.quantity-input');
    quantityInputs.forEach(input => {
        input.addEventListener('change', handleQuantityChange);
        input.addEventListener('input', handleQuantityChange);
    });
}

// تنظیم event listener ها
function setupEventListeners() {
    // جستجو
    const searchInput = document.getElementById('product_search');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchProducts();
            }
        });
    }

    // کیف پول
    const walletCheckbox = document.getElementById('use_wallet');
    if (walletCheckbox) {
        walletCheckbox.addEventListener('change', toggleWalletUsage);
    }

    const walletAmountInput = document.getElementById('wallet_amount');
    if (walletAmountInput) {
        walletAmountInput.addEventListener('input', updateOrderTotal);
    }
}

// تغییر تعداد محصول
function handleQuantityChange(event) {
    const input = event.target;
    const productId = input.dataset.productId;
    const productName = input.dataset.productName;
    const productCode = input.dataset.productCode;
    const unitPrice = parseFloat(input.dataset.unitPrice);
    const quantity = parseInt(input.value) || 0;

    if (quantity > 0) {
        orderItems[productId] = {
            productId: productId,
            productName: productName,
            productCode: productCode,
            unitPrice: unitPrice,
            quantity: quantity,
            totalPrice: quantity * unitPrice
        };
        
        // تغییر ظاهر input
        input.classList.remove('bg-light');
        input.classList.add('bg-light-success');
    } else {
        delete orderItems[productId];
        input.classList.remove('bg-light-success');
        input.classList.add('bg-light');
    }

    updateOrderDisplay();
    updateOrderTotal();
}

// اضافه کردن سریع محصول
function quickAdd(productId) {
    const input = document.querySelector(`input[data-product-id="${productId}"]`);
    if (input) {
        const currentValue = parseInt(input.value) || 0;
        input.value = currentValue + 1;
        
        // trigger change event
        const event = new Event('change', { bubbles: true });
        input.dispatchEvent(event);
        
        showNotification('محصول به سفارش اضافه شد', 'success');
    }
}

// بروزرسانی نمایش سفارش
function updateOrderDisplay() {
    const tbody = document.getElementById('order-items-tbody');
    const emptyRow = document.getElementById('empty-order-row');
    const totalRow = document.getElementById('order-total-row');
    
    // پاک کردن محتوای قبلی (بجز ردیف خالی)
    const existingRows = tbody.querySelectorAll('tr:not(#empty-order-row)');
    existingRows.forEach(row => row.remove());
    
    if (Object.keys(orderItems).length === 0) {
        emptyRow.style.display = '';
        totalRow.style.display = 'none';
    } else {
        emptyRow.style.display = 'none';
        totalRow.style.display = '';
        
        // اضافه کردن آیتم‌های سفارش
        Object.values(orderItems).forEach(item => {
            const row = createOrderItemRow(item);
            tbody.insertBefore(row, emptyRow);
        });
    }
}

// ایجاد ردیف آیتم سفارش
function createOrderItemRow(item) {
    const row = document.createElement('tr');
    row.className = 'order-item-row';
    
    row.innerHTML = `
        <td><strong>${item.productName}</strong></td>
        <td><code>${item.productCode}</code></td>
        <td>${formatPrice(item.unitPrice)}</td>
        <td class="text-center">
            <span class="badge bg-primary">${item.quantity}</span>
        </td>
        <td><strong class="text-success">${formatPrice(item.totalPrice)}</strong></td>
    `;
    
    return row;
}

// محاسبه و بروزرسانی مجموع سفارش
function updateOrderTotal() {
    const total = Object.values(orderItems).reduce((sum, item) => sum + item.totalPrice, 0);
    
    // بروزرسانی نمایش مجموع
    const totalElement = document.getElementById('order-total-amount');
    if (totalElement) {
        totalElement.textContent = formatPrice(total);
    }
    
    // بررسی حداقل مبلغ سفارش
    updateInvoiceButton(total);
    
    // بررسی قوانین و امتیازات
    checkOrderBenefits(total);
    
    // بروزرسانی هشدار حداقل مبلغ
    updateMinOrderAlert(total);
}

// بروزرسانی دکمه فاکتور
function updateInvoiceButton(total) {
    const viewInvoiceBtn = document.getElementById('view-invoice-btn');
    if (!viewInvoiceBtn) return;
    
    const walletAmount = getWalletUsageAmount();
    const finalAmount = Math.max(0, total - walletAmount);
    
    if (total >= minOrderAmount) {
        viewInvoiceBtn.disabled = false;
        viewInvoiceBtn.classList.remove('btn-secondary');
        viewInvoiceBtn.classList.add('btn-success');
        viewInvoiceBtn.innerHTML = '<i class="fas fa-file-invoice me-2"></i>مشاهده فاکتور';
    } else {
        viewInvoiceBtn.disabled = true;
        viewInvoiceBtn.classList.remove('btn-success');
        viewInvoiceBtn.classList.add('btn-secondary');
        const needed = formatPrice(minOrderAmount - total);
        viewInvoiceBtn.innerHTML = `<i class="fas fa-exclamation-circle me-2"></i>نیاز به ${needed} بیشتر`;
    }
}

// بروزرسانی هشدار حداقل مبلغ
function updateMinOrderAlert(total) {
    const alertElement = document.getElementById('min-order-alert');
    if (!alertElement) return;
    
    if (total < minOrderAmount) {
        const needed = minOrderAmount - total;
        alertElement.className = 'alert alert-warning';
        alertElement.innerHTML = `
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>مبلغ فعلی:</strong> ${formatPrice(total)} - 
            <strong>نیاز به:</strong> ${formatPrice(needed)} بیشتر برای رسیدن به حداقل مبلغ سفارش
        `;
    } else {
        alertElement.className = 'alert alert-success';
        alertElement.innerHTML = `
            <i class="fas fa-check-circle me-2"></i>
            <strong>مبلغ سفارش:</strong> ${formatPrice(total)} - 
            شما مجاز به ثبت سفارش هستید!
        `;
    }
}

// بررسی امتیازات سفارش
async function checkOrderBenefits(total) {
    if (total === 0) {
        hideOrderBenefits();
        hideEncouragement();
        return;
    }

    try {
        const response = await fetch('../ajax/get_order_benefits.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                amount: total,
                user_id: window.userId || null
            })
        });

        const data = await response.json();
        
        if (data.success) {
            if (data.benefits && data.benefits.length > 0) {
                displayBenefits(data.benefits, data.rule);
            } else {
                hideOrderBenefits();
            }
            
            if (data.next_rule) {
                displayEncouragement(data.next_rule, total);
            } else {
                hideEncouragement();
            }
        }
    } catch (error) {
        console.error('خطا در دریافت امتیازات:', error);
    }
}

// نمایش امتیازات
function displayBenefits(benefits, rule) {
    const benefitsCard = document.getElementById('order-benefits-card');
    const container = document.getElementById('benefits-container');
    
    if (!benefitsCard || !container) return;
    
    currentRule = rule;
    benefitsCard.style.display = 'block';
    
    let html = '<div class="row">';
    benefits.forEach((benefit, index) => {
        const isSelected = selectedBenefit === benefit.type;
        html += `
            <div class="col-md-6 mb-3">
                <div class="benefit-option ${isSelected ? 'selected' : ''}" 
                     onclick="selectBenefit('${benefit.type}', ${index})">
                    <div class="d-flex align-items-center">
                        <div class="form-check me-3">
                            <input class="form-check-input" type="radio" name="benefit" 
                                   value="${benefit.type}" ${isSelected ? 'checked' : ''}>
                        </div>
                        <div>
                            <h6 class="mb-1">${benefit.title}</h6>
                            <p class="mb-0 text-muted">${benefit.description}</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// مخفی کردن امتیازات
function hideOrderBenefits() {
    const benefitsCard = document.getElementById('order-benefits-card');
    if (benefitsCard) {
        benefitsCard.style.display = 'none';
    }
    selectedBenefit = null;
    currentRule = null;
}

// انتخاب امتیاز
function selectBenefit(type, index) {
    selectedBenefit = type;
    
    // بروزرسانی نمایش
    document.querySelectorAll('.benefit-option').forEach(option => {
        option.classList.remove('selected');
    });
    
    const selectedOption = document.querySelectorAll('.benefit-option')[index];
    if (selectedOption) {
        selectedOption.classList.add('selected');
        selectedOption.querySelector('input[name="benefit"]').checked = true;
    }
    
    // اگر اکسسوری انتخاب شد، نمایش محصولات اکسسوری
    if (type === 'accessories') {
        showAccessoryModal();
    }
    
    showNotification('امتیاز انتخاب شد', 'success');
}

// نمایش تشویق برای سفارش بیشتر
function displayEncouragement(nextRule, currentTotal) {
    const encouragementCard = document.getElementById('encouragement-card');
    const container = document.getElementById('encouragement-container');
    
    if (!encouragementCard || !container) return;
    
    const needed = nextRule.min_amount - currentTotal;
    const progress = Math.min(100, (currentTotal / nextRule.min_amount) * 100);
    
    encouragementCard.style.display = 'block';
    
    container.innerHTML = `
        <div class="encouragement-text mb-3">
            فقط ${formatPrice(needed)} دیگر اضافه کنید تا از امتیازات فوق‌العاده بهره‌مند شوید!
        </div>
        <div class="encouragement-progress">
            <div class="encouragement-progress-bar" style="width: ${progress}%"></div>
        </div>
        <div class="d-flex justify-content-between mb-3">
            <small class="text-muted">مبلغ فعلی: ${formatPrice(currentTotal)}</small>
            <small class="text-muted">هدف: ${formatPrice(nextRule.min_amount)}</small>
        </div>
        <div class="encouragement-benefits">
            <h6><i class="fas fa-gift me-2"></i>امتیازات در انتظار شما:</h6>
            <p class="mb-0 text-success">
                ${nextRule.benefit_description || 'امتیازات ویژه'}
            </p>
        </div>
    `;
}

// مخفی کردن تشویق
function hideEncouragement() {
    const encouragementCard = document.getElementById('encouragement-card');
    if (encouragementCard) {
        encouragementCard.style.display = 'none';
    }
}

// تغییر وضعیت استفاده از کیف پول
function toggleWalletUsage() {
    const useWallet = document.getElementById('use_wallet')?.checked;
    const walletAmountInput = document.getElementById('wallet_amount');
    
    if (!walletAmountInput) return;
    
    if (useWallet) {
        walletAmountInput.disabled = false;
        walletAmountInput.focus();
    } else {
        walletAmountInput.disabled = true;
        walletAmountInput.value = '';
        walletUsed = 0;
    }
    
    updateOrderTotal();
}

// دریافت مبلغ استفاده از کیف پول
function getWalletUsageAmount() {
    const useWallet = document.getElementById('use_wallet')?.checked;
    const walletAmountInput = document.getElementById('wallet_amount');
    
    if (!useWallet || !walletAmountInput) return 0;
    
    const amount = parseFloat(walletAmountInput.value) || 0;
    return Math.min(amount, walletBalance);
}

// نمایش modal اکسسوری
async function showAccessoryModal() {
    if (!currentRule || currentRule.benefit_type !== 'accessories') {
        return;
    }
    
    try {
        const response = await fetch('../ajax/get_accessories.php');
        const data = await response.json();
        
        if (data.success) {
            displayAccessoryProducts(data.products, currentRule.benefit_value);
            document.getElementById('max-accessory-value').textContent = formatPrice(currentRule.benefit_value);
            updateSelectedAccessoryValue();
            
            const modal = new bootstrap.Modal(document.getElementById('accessoryModal'));
            modal.show();
        }
    } catch (error) {
        console.error('خطا در دریافت اکسسوری‌ها:', error);
        showNotification('خطا در دریافت محصولات اکسسوری', 'error');
    }
}

// نمایش محصولات اکسسوری
function displayAccessoryProducts(products, maxValue) {
    const container = document.getElementById('accessory-products');
    if (!container) return;
    
    let html = '';
    products.forEach(product => {
        const price = product.price;
        const isSelected = selectedAccessories[product.id];
        
        html += `
            <div class="col-md-4 col-sm-6 mb-3">
                <div class="card accessory-product-card ${isSelected ? 'selected border-success' : ''}">
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                         style="height: 150px;">
                        ${product.main_image_url ? 
                            `<img src="${product.main_image_url}" class="img-fluid" style="max-height: 100%; object-fit: cover;">` :
                            `<i class="fas fa-image fa-2x text-muted"></i>`
                        }
                    </div>
                    <div class="card-body">
                        <h6 class="card-title">${product.name}</h6>
                        <p class="card-text">
                            <small class="text-muted">کد: ${product.code}</small><br>
                            <strong class="text-success">${formatPrice(price)}</strong>
                        </p>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" 
                                   id="acc_${product.id}" ${isSelected ? 'checked' : ''}
                                   onchange="toggleAccessory(${product.id}, '${product.name.replace(/'/g, "\\'")}', '${product.code}', ${price})">
                            <label class="form-check-label" for="acc_${product.id}">
                                انتخاب
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// تغییر وضعیت انتخاب اکسسوری
function toggleAccessory(productId, productName, productCode, price) {
    if (selectedAccessories[productId]) {
        delete selectedAccessories[productId];
    } else {
        const currentTotal = Object.values(selectedAccessories).reduce((sum, item) => sum + item.totalPrice, 0);
        
        if (currentTotal + price <= currentRule.benefit_value) {
            selectedAccessories[productId] = {
                productId: productId,
                productName: productName,
                productCode: productCode,
                unitPrice: price,
                quantity: 1,
                totalPrice: price
            };
        } else {
            document.getElementById(`acc_${productId}`).checked = false;
            showNotification('مجموع اکسسوری‌های انتخابی از حد مجاز تجاوز می‌کند', 'error');
            return;
        }
    }
    
    updateSelectedAccessoryValue();
    updateAccessoryCardAppearance(productId);
}

// بروزرسانی ظاهر کارت اکسسوری
function updateAccessoryCardAppearance(productId) {
    const card = document.querySelector(`#acc_${productId}`).closest('.card');
    if (selectedAccessories[productId]) {
        card.classList.add('selected', 'border-success');
    } else {
        card.classList.remove('selected', 'border-success');
    }
}

// بروزرسانی مقدار اکسسوری انتخاب شده
function updateSelectedAccessoryValue() {
    const total = Object.values(selectedAccessories).reduce((sum, item) => sum + item.totalPrice, 0);
    const element = document.getElementById('selected-accessory-value');
    if (element) {
        element.textContent = formatPrice(total);
    }
}

// تایید انتخاب اکسسوری
function confirmAccessorySelection() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('accessoryModal'));
    if (modal) {
        modal.hide();
    }
    
    showNotification('اکسسوری‌های انتخابی به سفارش اضافه شدند', 'success');
}

// فیلتر بر اساس دسته‌بندی
function filterByCategory(categoryId) {
    const products = document.querySelectorAll('.product-row');
    
    // بروزرسانی active link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    
    event.target.classList.add('active');
    
    products.forEach(product => {
        if (categoryId === 'all') {
            product.style.display = '';
        } else {
            const categories = (product.dataset.categories || '').split(',');
            if (categories.includes(categoryId.toString())) {
                product.style.display = '';
            } else {
                product.style.display = 'none';
            }
        }
    });
    
    showNotification(`فیلتر دسته‌بندی اعمال شد`, 'info');
}

// جستجو در محصولات
function searchProducts() {
    const searchTerm = document.getElementById('product_search')?.value.toLowerCase() || '';
    const products = document.querySelectorAll('.product-row');
    let visibleCount = 0;
    
    products.forEach(product => {
        const productName = product.querySelector('.product-title strong')?.textContent.toLowerCase() || '';
        const productCode = product.querySelector('.product-code')?.textContent.toLowerCase() || '';
        
        if (searchTerm === '' || productName.includes(searchTerm) || productCode.includes(searchTerm)) {
            product.style.display = '';
            visibleCount++;
        } else {
            product.style.display = 'none';
        }
    });
    
    if (searchTerm) {
        showNotification(`${visibleCount} محصول یافت شد`, 'info');
    }
}

// پاک کردن سفارش
function clearOrder() {
    if (Object.keys(orderItems).length === 0) {
        showNotification('سبد خرید خالی است', 'info');
        return;
    }
    
    if (confirm('آیا از پاک کردن کل سفارش اطمینان دارید؟')) {
        // پاک کردن تمام تعدادها
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.value = 0;
            input.classList.remove('bg-light-success');
            input.classList.add('bg-light');
        });
        
        orderItems = {};
        selectedBenefit = null;
        selectedAccessories = {};
        currentRule = null;
        walletUsed = 0;
        
        updateOrderDisplay();
        updateOrderTotal();
        hideOrderBenefits();
        hideEncouragement();
        
        showNotification('سبد خرید پاک شد', 'success');
    }
}

// مشاهده فاکتور
function viewInvoice() {
    const total = Object.values(orderItems).reduce((sum, item) => sum + item.totalPrice, 0);
    
    if (total < minOrderAmount) {
        showNotification('مبلغ سفارش کمتر از حداقل مجاز است', 'error');
        return;
    }
    
    if (Object.keys(orderItems).length === 0) {
        showNotification('لطفاً حداقل یک محصول انتخاب کنید', 'error');
        return;
    }
    
    // ذخیره اطلاعات سفارش
    const orderData = {
        items: orderItems,
        selectedBenefit: selectedBenefit,
        selectedAccessories: selectedAccessories,
        currentRule: currentRule,
        walletUsed: getWalletUsageAmount()
    };
    
    sessionStorage.setItem('orderData', JSON.stringify(orderData));
    
    // انتقال به صفحه فاکتور
    window.location.href = 'invoice.php';
}

// فرمت کردن قیمت
function formatPrice(price) {
    return new Intl.NumberFormat('fa-IR').format(Math.round(price)) + ' ریال';
}

// نمایش اعلان
function showNotification(message, type = 'info') {
    const alertClass = {
        'success': 'alert-success',
        'error': 'alert-danger', 
        'warning': 'alert-warning',
        'info': 'alert-info'
    }[type] || 'alert-info';
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 80px; left: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // حذف خودکار بعد از 4 ثانیه
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 4000);
}