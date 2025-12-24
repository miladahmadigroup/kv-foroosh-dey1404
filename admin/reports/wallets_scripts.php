<script>
function showWalletHistory(userId) {
    const modal = new bootstrap.Modal(document.getElementById('walletHistoryModal'));
    const content = document.getElementById('walletHistoryContent');
    
    // نمایش loading
    content.innerHTML = `
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">در حال بارگذاری...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    // درخواست AJAX برای دریافت تاریخچه
    fetch(`get_wallet_history.php?user_id=${userId}`)
        .then(response => response.text())
        .then(data => {
            content.innerHTML = data;
        })
        .catch(error => {
            content.innerHTML = `
                <div class="alert alert-danger">
                    خطا در بارگذاری تاریخچه کیف پول
                </div>
            `;
        });
}

// تنظیمات چاپ
window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    document.querySelectorAll('.btn-toolbar, .card-header').forEach(el => {
        el.style.display = '';
    });
});
</script>