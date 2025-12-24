<!-- نمودارهای سفارشات -->
<div class="row mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-donut me-2"></i>توزیع بر اساس وضعیت
                </h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>توزیع بر اساس نوع مشتری
                </h5>
            </div>
            <div class="card-body">
                <canvas id="customerTypeChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- نمودار روند روزانه -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>روند روزانه سفارش‌ها
                </h5>
            </div>
            <div class="card-body">
                <canvas id="dailyTrendChart" width="400" height="100"></canvas>
            </div>
        </div>
    </div>
</div>