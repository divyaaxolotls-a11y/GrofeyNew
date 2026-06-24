{{-- resources/views/seller/reports/product-demand.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Product Demand Report')

@push('styles')
<style>
.rpt-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1.1rem 1.25rem;
    transition: box-shadow .2s;
}
.rpt-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.07); }
.rpt-card .rc-label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: #9ca3af;
    margin-bottom: 6px;
}
.rpt-card .rc-val {
    font-size: 28px;
    font-weight: 700;
    line-height: 1;
    color: #111827;
}
.rpt-card .rc-sub { font-size: 12px; color: #9ca3af; margin-top: 5px; }
.chart-panel {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1.25rem;
}
.chart-panel .cp-title {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.demand-badge-high { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.demand-badge-low  { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-chart-bar me-2 text-primary"></i>Product Demand Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Identify high-demand and low-demand products by quantity sold and revenue
            </p>
        </div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2" id="lastUpdated" style="font-size:12px">
            <i class="ti ti-clock me-1"></i>Loading…
        </span>
    </div>

    {{-- Filters --}}
    @include('seller.reports.partials.filter-bar')

    {{-- Metric cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="rpt-card">
                <div class="rc-label">Total Products Sold</div>
                <div class="rc-val" id="m-total">—</div>
                <div class="rc-sub">Unique products</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #10b981">
                <div class="rc-label" style="color:#10b981">Total Qty Sold</div>
                <div class="rc-val" style="color:#10b981" id="m-qty">—</div>
                <div class="rc-sub">Units delivered</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Total Revenue</div>
                <div class="rc-val" style="color:#6366f1;font-size:22px" id="m-revenue">—</div>
                <div class="rc-sub">From delivered orders</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Top Product</div>
                <div class="rc-val" style="font-size:16px;color:#f59e0b" id="m-top">—</div>
                <div class="rc-sub">Highest qty sold</div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-flame text-danger"></i>Top 10 High Demand Products (Qty Sold)
                </div>
                <div style="position:relative;height:260px">
                    <canvas id="highDemandChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-trending-down text-warning"></i>Top 10 Low Demand Products (Qty Sold)
                </div>
                <div style="position:relative;height:260px">
                    <canvas id="lowDemandChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Revenue chart --}}
    <div class="chart-panel mb-4">
        <div class="cp-title">
            <i class="ti ti-currency-rupee text-primary"></i>Top 10 Products by Revenue
        </div>
        <div style="position:relative;height:240px">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    {{-- Full product table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold"><i class="ti ti-table me-1 text-muted"></i>All Products</span>
            <!--<button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">-->
            <!--    <i class="ti ti-download me-1"></i>Export CSV-->
            <!--</button>-->
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="productTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Product</th>
                            <th class="text-center">Qty Sold</th>
                            <th>Revenue</th>
                            <th class="text-center">Orders</th>
                            <th class="text-center">Demand</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2"></div>Loading…
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
const DATA_URL = '{{ route("seller.reports.product-demand.data") }}';
const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

let highChart = null, lowChart = null, revChart = null;

async function loadReport() {
    try {
        const qs  = new URLSearchParams(getFilterParams()).toString();
        const res = await fetch(`${DATA_URL}?${qs}`);
        const d   = await res.json();

        // Metrics
        document.getElementById('m-total').textContent   = d.summary.total_products;
        document.getElementById('m-qty').textContent     = d.summary.total_qty_sold;
        document.getElementById('m-revenue').textContent = fmt(d.summary.total_revenue);
        document.getElementById('m-top').textContent     = d.summary.top_product;
        document.getElementById('lastUpdated').innerHTML =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // High demand bar chart
        if (highChart) highChart.destroy();
        highChart = new Chart(document.getElementById('highDemandChart'), {
            type: 'bar',
            data: {
                labels: d.highDemand.map(p => p.name.length > 20 ? p.name.slice(0,20)+'…' : p.name),
                datasets: [{
                    label: 'Qty Sold',
                    data: d.highDemand.map(p => p.qty_sold),
                    backgroundColor: '#10b981',
                    borderRadius: 6,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } },
            },
        });

        // Low demand bar chart
        if (lowChart) lowChart.destroy();
        lowChart = new Chart(document.getElementById('lowDemandChart'), {
            type: 'bar',
            data: {
                labels: d.lowDemand.map(p => p.name.length > 20 ? p.name.slice(0,20)+'…' : p.name),
                datasets: [{
                    label: 'Qty Sold',
                    data: d.lowDemand.map(p => p.qty_sold),
                    backgroundColor: '#ef4444',
                    borderRadius: 6,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } },
            },
        });

        // Revenue chart
        const top10rev = [...d.productData].sort((a,b) => b.revenue - a.revenue).slice(0,10);
        if (revChart) revChart.destroy();
        revChart = new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: top10rev.map(p => p.name.length > 20 ? p.name.slice(0,20)+'…' : p.name),
                datasets: [{
                    label: 'Revenue',
                    data: top10rev.map(p => p.revenue),
                    backgroundColor: '#6366f1',
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } },
            },
        });

        // Determine demand label
        const maxQty = Math.max(...d.productData.map(p => p.qty_sold), 1);
        const threshold = maxQty * 0.3;

        // Table
        document.getElementById('productTableBody').innerHTML =
            d.productData.length
            ? d.productData.map((p, i) => {
                const isHigh = p.qty_sold >= threshold;
                return `<tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${p.name}</td>
                    <td class="text-center">${p.qty_sold}</td>
                    <td class="text-success fw-semibold">${fmt(p.revenue)}</td>
                    <td class="text-center">${p.orders}</td>
                    <td class="text-center">
                        <span class="${isHigh ? 'demand-badge-high' : 'demand-badge-low'}">
                            ${isHigh ? 'High' : 'Low'}
                        </span>
                    </td>
                </tr>`;
            }).join('')
            : '<tr><td colspan="6" class="text-center py-4 text-muted">No delivered orders found</td></tr>';

    } catch (e) {
        console.error(e);
    }
}

function getFilterParams() {
    return {
        range: document.getElementById('rangeSelect')?.value ?? '30',
        from:  document.getElementById('fromDate')?.value ?? '',
        to:    document.getElementById('toDate')?.value ?? '',
    };
}

function exportTableToCSV(tableId, filename) {
    const rows = [...document.querySelectorAll(`#${tableId} tr`)];
    const csv  = rows.map(r => [...r.querySelectorAll('th,td')].map(c => `"${c.innerText}"`).join(',')).join('\n');
    const a    = Object.assign(document.createElement('a'), {
        href: 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv),
        download: filename + '.csv',
    });
    a.click();
}

document.getElementById('applyFilterBtn')?.addEventListener('click', loadReport);
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('productTable', 'product-demand-report'));

loadReport();
</script>
@endpush