{{-- resources/views/seller/reports/coupon.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Coupon & Promo Report')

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
.badge-pct  { background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.badge-flat { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-ticket me-2 text-primary"></i>Coupon & Promo Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Track coupon usage, discount given, and promo performance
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
                <div class="rc-label">Total Coupons Used</div>
                <div class="rc-val" id="m-total">—</div>
                <div class="rc-sub">In selected period</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Total Discount Given</div>
                <div class="rc-val" style="color:#ef4444;font-size:22px" id="m-discount">—</div>
                <div class="rc-sub">Revenue impact</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Unique Coupons</div>
                <div class="rc-val" style="color:#6366f1" id="m-unique">—</div>
                <div class="rc-sub">Different codes used</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Top Coupon</div>
                <div class="rc-val" style="font-size:20px;color:#f59e0b" id="m-top">—</div>
                <div class="rc-sub">Most used code</div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-trending-up text-primary"></i>Daily Coupon Usage Trend
                </div>
                <div style="position:relative;height:240px">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-bar text-primary"></i>Top Coupons by Usage
                </div>
                <div style="position:relative;height:240px">
                    <canvas id="usageChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Coupon table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-table me-1 text-muted"></i>Coupon Performance
            </span>
            <button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">
                <i class="ti ti-download me-1"></i>Export CSV
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="couponTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Coupon Code</th>
                            <th>Type</th>
                            <th>Discount Value</th>
                            <th class="text-center">Times Used</th>
                            <th>Total Discount Given</th>
                        </tr>
                    </thead>
                    <tbody id="couponTableBody">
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
const DATA_URL = '{{ route("seller.reports.coupons.data") }}';
const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });

let trendChart = null, usageChart = null;

async function loadReport() {
    document.getElementById('couponTableBody').innerHTML =
        '<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const qs  = new URLSearchParams(getFilterParams()).toString();
        const res = await fetch(`${DATA_URL}?${qs}`);
        const d   = await res.json();

        // Metrics
        document.getElementById('m-total').textContent    = d.summary.total_coupons_used;
        document.getElementById('m-discount').textContent = fmt(d.summary.total_discount);
        document.getElementById('m-unique').textContent   = d.summary.unique_coupons;
        document.getElementById('m-top').textContent      = d.summary.top_coupon;
        document.getElementById('lastUpdated').innerHTML  =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // Trend chart
        const sorted = [...d.trend].sort((a, b) => a.date.localeCompare(b.date));
        if (trendChart) trendChart.destroy();
        trendChart = new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: sorted.map(t => t.date.slice(5)),
                datasets: [
                    {
                        label: 'Coupons Used',
                        data: sorted.map(t => t.count),
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99,102,241,.1)',
                        fill: true,
                        tension: .4,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                    {
                        label: 'Discount Given',
                        data: sorted.map(t => t.discount),
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239,68,68,.07)',
                        fill: true,
                        tension: .4,
                        pointRadius: 3,
                        borderWidth: 2,
                        yAxisID: 'y2',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y:  { beginAtZero: true, position: 'left' },
                    y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } },
                },
            },
        });

        // Usage bar chart top 10
        const top10 = [...d.usages].slice(0, 10);
        if (usageChart) usageChart.destroy();
        usageChart = new Chart(document.getElementById('usageChart'), {
            type: 'bar',
            data: {
                labels: top10.map(u => u.code),
                datasets: [{
                    label: 'Times Used',
                    data: top10.map(u => u.usage_count),
                    backgroundColor: '#6366f1',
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

        // Table
        document.getElementById('couponTableBody').innerHTML =
            d.usages.length
            ? d.usages.map((u, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-bold" style="letter-spacing:1px">${u.code}</td>
                    <td>
                        <span class="${u.discount_type === 'percentage' ? 'badge-pct' : 'badge-flat'}">
                            ${u.discount_type}
                        </span>
                    </td>
                    <td class="fw-semibold">
                        ${u.discount_type === 'percentage' ? u.discount_value + '%' : fmt(u.discount_value)}
                    </td>
                    <td class="text-center fw-bold text-primary">${u.usage_count}</td>
                    <td class="fw-semibold text-danger">${fmt(u.total_discount)}</td>
                </tr>`).join('')
            : '<tr><td colspan="6" class="text-center py-5 text-muted">No coupons used in this period</td></tr>';

    } catch (e) {
        console.error(e);
        document.getElementById('couponTableBody').innerHTML =
            '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load data.</td></tr>';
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
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('couponTable', 'coupon-report'));

loadReport();
</script>
@endpush