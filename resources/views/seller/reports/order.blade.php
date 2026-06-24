{{-- resources/views/seller/reports/order.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Order Report')

@push('styles')
<style>
/* ── Metric cards ── */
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
.rpt-card .rc-sub {
    font-size: 12px;
    color: #9ca3af;
    margin-top: 5px;
}

/* ── Chart wrapper ── */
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

/* ── Status badges ── */
.sb { display:inline-block; padding:3px 11px; border-radius:20px; font-size:11.5px; font-weight:600; }
.sb-delivered  { background:#d1fae5; color:#065f46; }
.sb-pending    { background:#fef3c7; color:#92400e; }
.sb-processing { background:#dbeafe; color:#1e40af; }
.sb-cancelled  { background:#fee2e2; color:#991b1b; }
.sb-returned   { background:#fce7f3; color:#9d174d; }
.sb-unknown    { background:#f3f4f6; color:#6b7280; }

/* ── Progress bar rows ── */
.pb-row { display:flex; align-items:center; gap:10px; margin-bottom:11px; }
.pb-row .pb-label { font-size:12.5px; color:#6b7280; width:88px; flex-shrink:0; text-transform:capitalize; }
.pb-row .pb-bar   { flex:1; background:#f3f4f6; border-radius:20px; height:8px; overflow:hidden; }
.pb-row .pb-fill  { height:8px; border-radius:20px; transition:width .5s ease; }
.pb-row .pb-count { font-size:12px; font-weight:600; min-width:72px; text-align:right; color:#374151; }

/* ── Legend dots ── */
.lg-dot { width:10px; height:10px; border-radius:3px; display:inline-block; flex-shrink:0; }
.legend-row { display:flex; flex-wrap:wrap; gap:12px; margin-bottom:10px; font-size:12px; color:#6b7280; }
.legend-row span { display:flex; align-items:center; gap:5px; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- ── Page header ── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-package me-2 text-primary"></i>Order Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Track order flow, status breakdown, payment methods and revenue
            </p>
        </div>
        <div class="d-flex gap-2">
            <span class="badge bg-primary-subtle text-primary px-3 py-2" id="lastUpdated" style="font-size:12px">
                <i class="ti ti-clock me-1"></i>Loading…
            </span>
        </div>
    </div>

    {{-- ── Filters ── --}}
    @include('seller.reports.partials.filter-bar', [
        'showStatus'  => true,
        'showPayment' => true,
    ])

    {{-- ── Metric cards ── --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card">
                <div class="rc-label">Total Orders</div>
                <div class="rc-val" id="m-total">—</div>
                <div class="rc-sub">In selected period</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #10b981">
                <div class="rc-label" style="color:#10b981">Delivered</div>
                <div class="rc-val" style="color:#10b981" id="m-delivered">—</div>
                <div class="rc-sub" id="m-delivered-pct">0% of total</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Pending</div>
                <div class="rc-val" style="color:#f59e0b" id="m-pending">—</div>
                <div class="rc-sub">Awaiting dispatch</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #3b82f6">
                <div class="rc-label" style="color:#3b82f6">Processing</div>
                <div class="rc-val" style="color:#3b82f6" id="m-processing">—</div>
                <div class="rc-sub">In progress</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Cancelled</div>
                <div class="rc-val" style="color:#ef4444" id="m-cancelled">—</div>
                <div class="rc-sub">By customer / seller</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #ec4899">
                <div class="rc-label" style="color:#ec4899">Returned</div>
                <div class="rc-val" style="color:#ec4899" id="m-returned">—</div>
                <div class="rc-sub">Refund initiated</div>
            </div>
        </div>
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Revenue</div>
                <div class="rc-val" style="color:#6366f1; font-size:22px;" id="m-revenue">—</div>
                <div class="rc-sub">From delivered orders</div>
            </div>
        </div>
    </div>

    {{-- ── Charts row 1: Donut + Trend ── --}}
    <div class="row g-3 mb-3">

        {{-- Donut --}}
        <div class="col-lg-4">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-primary"></i>
                    Orders by Status
                </div>
                <div class="legend-row" id="donutLegend"></div>
                <div style="position:relative;height:220px">
                    <canvas id="donutChart"
                            role="img"
                            aria-label="Donut chart showing order count split by status"></canvas>
                </div>
            </div>
        </div>

        {{-- Line trend --}}
        <div class="col-lg-8">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-trending-up text-primary"></i>
                    Daily Order Trend
                </div>
                <div class="legend-row">
                    <span><span class="lg-dot" style="background:#6366f1"></span>Total</span>
                    <span><span class="lg-dot" style="background:#10b981;border-style:dashed;border:1.5px dashed #10b981;background:transparent"></span>Delivered</span>
                    <span><span class="lg-dot" style="border:1.5px dashed #f59e0b;background:transparent"></span>Pending</span>
                </div>
                <div style="position:relative;height:210px">
                    <canvas id="trendChart"
                            role="img"
                            aria-label="Line chart of daily total, delivered and pending orders"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Charts row 2: Progress + Payment bar ── --}}
    <div class="row g-3 mb-4">

        {{-- Status progress --}}
        <div class="col-md-6">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-list-check text-primary"></i>
                    Status Distribution
                </div>
                <div id="statusProgress" class="mt-2"></div>
            </div>
        </div>

        {{-- Payment bar --}}
        <div class="col-md-6">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-credit-card text-primary"></i>
                    Payment Method Breakdown
                </div>
                <div style="position:relative;height:200px">
                    <canvas id="paymentChart"
                            role="img"
                            aria-label="Bar chart of orders grouped by payment method"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Orders table ── --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-table me-1 text-muted"></i>Recent Orders
            </span>
            <small class="text-muted" id="tableCount"></small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="orderTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Order ID</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th class="text-center">Qty</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="orderTableBody">
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <div class="spinner-border spinner-border-sm me-2"></div>
                                Loading report data…
                            </td>
                        </tr>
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
/* ── Config ── */
const DATA_URL = '{{ route("seller.reports.orders.data") }}';

const STATUS_COLORS = {
    delivered:  '#10b981',
    pending:    '#f59e0b',
    processing: '#3b82f6',
    cancelled:  '#ef4444',
    returned:   '#ec4899',
    unknown:    '#9ca3af',
};
const BADGE = {
    delivered:'sb-delivered', pending:'sb-pending',
    processing:'sb-processing', cancelled:'sb-cancelled',
    returned:'sb-returned',
};

let donutChart = null, trendChart = null, paymentChart = null;

const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });
const pct  = (n, t) => t ? Math.round(n / t * 100) + '%' : '0%';

/* ── Main loader ── */
async function loadReport() {
    document.getElementById('orderTableBody').innerHTML =
        '<tr><td colspan="8" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const qs  = new URLSearchParams(getFilterParams()).toString();
        const res = await fetch(`${DATA_URL}?${qs}`);
        const d   = await res.json();

        renderMetrics(d.summary);
        renderDonut(d.statusBreakdown);
        renderTrend(d.trend);
        renderPayment(d.paymentBreakdown);
        renderProgress(d.statusBreakdown, d.summary.total);
        renderTable(d.rows);

        document.getElementById('lastUpdated').innerHTML =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();
    } catch (e) {
        document.getElementById('orderTableBody').innerHTML =
            '<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load data. Please try again.</td></tr>';
    }
}

/* ── Metric cards ── */
function renderMetrics(s) {
    document.getElementById('m-total').textContent      = s.total;
    document.getElementById('m-delivered').textContent  = s.delivered;
    document.getElementById('m-pending').textContent    = s.pending;
    document.getElementById('m-processing').textContent = s.processing;
    document.getElementById('m-cancelled').textContent  = s.cancelled;
    document.getElementById('m-returned').textContent   = s.returned;
    document.getElementById('m-revenue').textContent    = fmt(s.revenue);
    document.getElementById('m-delivered-pct').textContent = pct(s.delivered, s.total) + ' of total';
}

/* ── Donut chart ── */
function renderDonut(breakdown) {
    const labels = breakdown.map(b => b.status);
    const data   = breakdown.map(b => b.count);
    const colors = labels.map(l => STATUS_COLORS[l] || '#9ca3af');

    // Legend
    document.getElementById('donutLegend').innerHTML =
        breakdown.map((b, i) =>
            `<span><span class="lg-dot" style="background:${colors[i]}"></span>
             ${b.status} — <strong>${b.count}</strong></span>`
        ).join('');

    if (donutChart) donutChart.destroy();
    donutChart = new Chart(document.getElementById('donutChart'), {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: colors,
                borderWidth: 3,
                borderColor: '#fff',
                hoverBorderColor: '#fff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: { legend: { display: false } },
        },
    });
}

/* ── Line trend chart ── */
function renderTrend(trend) {
    const sorted = [...trend].sort((a, b) => a.date.localeCompare(b.date));
    const labels = sorted.map(t => t.date.slice(5));   // MM-DD

    if (trendChart) trendChart.destroy();
    trendChart = new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Total',
                    data: sorted.map(t => t.total),
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99,102,241,.10)',
                    fill: true,
                    tension: .4,
                    pointRadius: 4,
                    borderWidth: 2,
                },
                {
                    label: 'Delivered',
                    data: sorted.map(t => t.delivered),
                    borderColor: '#10b981',
                    borderDash: [5, 3],
                    tension: .4,
                    pointRadius: 3,
                    borderWidth: 2,
                    fill: false,
                },
                {
                    label: 'Pending',
                    data: sorted.map(t => t.pending),
                    borderColor: '#f59e0b',
                    borderDash: [3, 4],
                    tension: .4,
                    pointRadius: 3,
                    borderWidth: 2,
                    fill: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { font: { size: 11 }, maxRotation: 45, autoSkip: false } },
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
            },
        },
    });
}

/* ── Payment bar chart ── */
function renderPayment(breakdown) {
    if (paymentChart) paymentChart.destroy();
    paymentChart = new Chart(document.getElementById('paymentChart'), {
        type: 'bar',
        data: {
            labels: breakdown.map(b => b.method),
            datasets: [{
                label: 'Orders',
                data: breakdown.map(b => b.count),
                backgroundColor: ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6'],
                borderRadius: 7,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
        },
    });
}

/* ── Status progress bars ── */
function renderProgress(breakdown, total) {
    const ORDER = ['delivered','pending','processing','cancelled','returned'];
    const sorted = ORDER.map(s => breakdown.find(b => b.status === s) || { status: s, count: 0 });

    document.getElementById('statusProgress').innerHTML = sorted.map(b => {
        const p = total ? Math.round(b.count / total * 100) : 0;
        const c = STATUS_COLORS[b.status] || '#9ca3af';
        return `<div class="pb-row">
            <div class="pb-label">${b.status}</div>
            <div class="pb-bar">
                <div class="pb-fill" style="width:${p}%;background:${c}"></div>
            </div>
            <div class="pb-count">${b.count} <small class="text-muted fw-normal">(${p}%)</small></div>
        </div>`;
    }).join('');
}

/* ── Orders table ── */
function renderTable(rows) {
    document.getElementById('tableCount').textContent = `Showing ${rows.length} records`;
    if (!rows.length) {
        document.getElementById('orderTableBody').innerHTML =
            '<tr><td colspan="8" class="text-center py-5 text-muted">No records found for this filter</td></tr>';
        return;
    }
    document.getElementById('orderTableBody').innerHTML = rows.map(r => `
        <tr>
            <td class="ps-3 fw-semibold text-primary">#${r.order_id ?? '—'}</td>
            <td>${r.customer ?? '—'}</td>
            <td class="text-muted" style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"
                title="${r.product ?? ''}">${r.product ?? '—'}</td>
            <td class="text-center">${r.qty ?? 0}</td>
            <td class="fw-semibold">${fmt(r.subtotal)}</td>
            <td><span class="badge bg-light text-dark border" style="font-size:11px">${r.payment ?? '—'}</span></td>
            <td><span class="sb ${BADGE[r.status] ?? 'sb-unknown'}">${r.status ?? '—'}</span></td>
            <td class="text-muted" style="font-size:12px">${r.date ?? '—'}</td>
        </tr>
    `).join('');
}

/* ── Wire up buttons ── */
document.getElementById('applyFilterBtn')?.addEventListener('click', loadReport);
document.getElementById('exportCsvBtn')?.addEventListener('click', () => {
    exportTableToCSV('orderTable', 'order-report');
});

/* ── Initial load ── */
loadReport();
</script>
@endpush