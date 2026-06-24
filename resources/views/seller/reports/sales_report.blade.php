@extends('seller.layouts.app')

@section('title', 'Sales Report')

@section('content')
<div class="container-xl">
    <!-- Page Header -->
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">Sales Analytics Report</h2>
            </div>
            <div class="col-auto ms-auto">
                <div class="d-flex">
                    <input type="date" id="from_date" class="form-control me-2" value="{{ date('Y-m-d', strtotime('-30 days')) }}">
                    <input type="date" id="to_date" class="form-control me-2" value="{{ date('Y-m-d') }}">
                    <button id="filter_btn" class="btn btn-primary">
                        <i class="ti ti-filter"></i> Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row row-cards mt-3">
        <div class="col-sm-6 col-lg-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-primary text-white avatar"><i class="ti ti-currency-dollar"></i></span>
                        </div>
                        <div class="col">
                            <div class="font-weight-medium">Total Revenue</div>
                            <div class="text-muted" id="stat_revenue">₹ 0.00</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-green text-white avatar"><i class="ti ti-shopping-cart"></i></span>
                        </div>
                        <div class="col">
                            <div class="font-weight-medium">Total Orders</div>
                            <div class="text-muted" id="stat_orders">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <span class="bg-yellow text-white avatar"><i class="ti ti-package"></i></span>
                        </div>
                        <div class="col">
                            <div class="font-weight-medium">Items Sold</div>
                            <div class="text-muted" id="stat_items">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. Day-wise Sales Chart -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Day-wise Sales Trend</h3>
                </div>
                <div class="card-body">
                    <canvas id="dayWiseChart" style="max-height: 300px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <!-- 3. Category-wise Sales -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Category-wise Sales</h3></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>Category</th><th>Qty</th><th>Revenue</th></tr>
                        </thead>
                        <tbody id="category_table_body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. Brand-wise Sales -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Brand-wise Sales</h3></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>Brand</th><th>Qty</th><th>Revenue</th></tr>
                        </thead>
                        <tbody id="brand_table_body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Item-wise Sales (High Demand) -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Item-wise Sales (High Demand Items)</h3>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-striped">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Orders</th>
                                <th>Qty Sold</th>
                                <th>Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody id="item_table_body">
                            <!-- Data populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let dayChart = null;

    $(document).ready(function() {
        loadData();

        $('#filter_btn').click(function() {
            loadData();
        });
    });

    function loadData() {
        const from = $('#from_date').val();
        const to = $('#to_date').val();

        $.ajax({
            url: "{{ route('seller.reports.sales.data') }}",
            type: "GET",
            data: { from: from, to: to },
            success: function(res) {
                // Update Summary
                $('#stat_revenue').text('₹ ' + res.summary.total_revenue.toLocaleString());
                $('#stat_orders').text(res.summary.total_orders);
                $('#stat_items').text(res.summary.total_items);

                // 1. Render Day-wise Chart
                renderDayChart(res.dayWise);

                // 2. Render Item-wise Table
                let itemHtml = '';
                res.itemWise.forEach(item => {
                    itemHtml += `<tr>
                        <td>${item.product_name}</td>
                        <td>${item.order_count}</td>
                        <td>${item.qty_sold}</td>
                        <td>₹ ${parseFloat(item.total_revenue).toFixed(2)}</td>
                    </tr>`;
                });
                $('#item_table_body').html(itemHtml);

                // 3. Render Category Table
                let catHtml = '';
                res.categoryWise.forEach(cat => {
                    catHtml += `<tr>
                        <td>${cat.category_name}</td>
                        <td>${cat.qty_sold}</td>
                        <td>₹ ${parseFloat(cat.total_revenue).toFixed(2)}</td>
                    </tr>`;
                });
                $('#category_table_body').html(catHtml);

                // 4. Render Brand Table
                let brandHtml = '';
                res.brandWise.forEach(b => {
                    brandHtml += `<tr>
                        <td>${b.brand_name}</td>
                        <td>${b.qty_sold}</td>
                        <td>₹ ${parseFloat(b.total_revenue).toFixed(2)}</td>
                    </tr>`;
                });
                $('#brand_table_body').html(brandHtml);
            }
        });
    }

    function renderDayChart(data) {
        const ctx = document.getElementById('dayWiseChart').getContext('2d');
        const labels = data.map(d => d.date);
        const values = data.map(d => d.revenue);

        if (dayChart) dayChart.destroy();

        dayChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Daily Revenue',
                    data: values,
                    borderColor: '#206bc4',
                    backgroundColor: 'rgba(32, 107, 196, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }
</script>
@endpush