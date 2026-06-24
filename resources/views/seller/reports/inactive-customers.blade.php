{{-- resources/views/seller/reports/inactive-customers.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Inactive Customers Report')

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
.risk-high   { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.risk-medium { background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.risk-low    { background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-user-off me-2 text-danger"></i>Inactive Customers Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Customers who have not placed an order within the selected period
            </p>
        </div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2" id="lastUpdated" style="font-size:12px">
            <i class="ti ti-clock me-1"></i>Loading…
        </span>
    </div>

    {{-- Filter --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label mb-1" style="font-size:12px;font-weight:600">Inactive for more than</label>
                    <select class="form-select form-select-sm" id="daysSelect" style="width:150px">
                        <option value="1">Today</option>
                        <option value="30">30 days</option>
                        <option value="45">45 days</option>
                        <option value="60" selected>60 days</option>
                        <option value="90">90 days</option>
                        <option value="120">120 days</option>
                        <option value="180">180 days</option>
                        <option value="365">365 days</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-primary btn-sm px-4" id="applyFilterBtn">
                        <i class="ti ti-filter me-1"></i>Apply
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Metric cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Inactive Customers</div>
                <div class="rc-val" style="color:#ef4444" id="m-total">—</div>
                <div class="rc-sub" id="m-sub">No order in 60 days</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Avg Inactive Days</div>
                <div class="rc-val" style="color:#f59e0b" id="m-avg">—</div>
                <div class="rc-sub">Average days since last order</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Lost Revenue</div>
                <div class="rc-val" style="color:#6366f1;font-size:20px" id="m-revenue">—</div>
                <div class="rc-sub">Total spent by inactive customers</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #3b82f6">
                <div class="rc-label" style="color:#3b82f6">Threshold</div>
                <div class="rc-val" style="color:#3b82f6" id="m-threshold">—</div>
                <div class="rc-sub">Days set as inactive cutoff</div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-danger"></i>Risk Level Distribution
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="riskDonut"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-clock-off text-warning"></i>Top 10 Most Inactive Customers (Days)
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="inactiveBar"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Inactive customers table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-table me-1 text-muted"></i>Inactive Customers List
            </span>
            <button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">
                <i class="ti ti-download me-1"></i>Export CSV
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="inactiveTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th class="text-center">Total Orders</th>
                            <th>Total Spent</th>
                            <th>Last Order</th>
                            <th class="text-center">Days Inactive</th>
                            <th class="text-center">Risk</th>
                        </tr>
                    </thead>
                    <tbody id="inactiveTableBody">
                        <tr><td colspan="9" class="text-center py-5 text-muted">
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
const DATA_URL = '{{ route("seller.reports.inactive-customers.data") }}';
const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

let riskChart = null, barChart = null;

function getRisk(days, threshold) {
    if (days >= threshold * 2) return 'high';
    if (days >= threshold * 1.5) return 'medium';
    return 'low';
}

async function loadReport() {
    document.getElementById('inactiveTableBody').innerHTML =
        '<tr><td colspan="9" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const days = document.getElementById('daysSelect').value;
        const res  = await fetch(`${DATA_URL}?days=${days}`);
        const d    = await res.json();

        const threshold = d.summary.threshold_days;

        // Metrics
        document.getElementById('m-total').textContent     = d.summary.total_inactive;
        document.getElementById('m-avg').textContent       = d.summary.avg_days + ' days';
        document.getElementById('m-revenue').textContent   = fmt(d.summary.total_lost_revenue);
        document.getElementById('m-threshold').textContent = threshold + ' days';
        document.getElementById('m-sub').textContent       = `No order in ${threshold} days`;
        document.getElementById('lastUpdated').innerHTML   =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // Risk counts
        const high   = d.inactive.filter(c => getRisk(c.days_inactive, threshold) === 'high').length;
        const medium = d.inactive.filter(c => getRisk(c.days_inactive, threshold) === 'medium').length;
        const low    = d.inactive.filter(c => getRisk(c.days_inactive, threshold) === 'low').length;

        // Donut
        if (riskChart) riskChart.destroy();
        riskChart = new Chart(document.getElementById('riskDonut'), {
            type: 'doughnut',
            data: {
                labels: ['High Risk', 'Medium Risk', 'Low Risk'],
                datasets: [{
                    data: [high, medium, low],
                    backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6'],
                    borderWidth: 3,
                    borderColor: '#fff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: { legend: { position: 'bottom' } },
            },
        });

        // Bar chart top 10
        const top10 = [...d.inactive].slice(0, 10);
        if (barChart) barChart.destroy();
        barChart = new Chart(document.getElementById('inactiveBar'), {
            type: 'bar',
            data: {
                labels: top10.map(c => c.name.length > 18 ? c.name.slice(0,18)+'…' : c.name),
                datasets: [{
                    label: 'Days Inactive',
                    data: top10.map(c => c.days_inactive),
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

        // Table
        document.getElementById('inactiveTableBody').innerHTML =
            d.inactive.length
            ? d.inactive.map((c, i) => {
                const risk = getRisk(c.days_inactive, threshold);
                return `<tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${c.name}</td>
                    <td class="text-muted">${c.email}</td>
                    <td class="text-muted">${c.phone}</td>
                    <td class="text-center">${c.total_orders}</td>
                    <td class="fw-semibold text-success">${fmt(c.total_spent)}</td>
                    <td class="text-muted" style="font-size:12px">${c.last_order}</td>
                    <td class="text-center fw-bold text-danger">${c.days_inactive}</td>
                    <td class="text-center">
                        <span class="risk-${risk}">${risk.charAt(0).toUpperCase() + risk.slice(1)}</span>
                    </td>
                </tr>`;
            }).join('')
            : '<tr><td colspan="9" class="text-center py-5 text-muted">No inactive customers found 🎉</td></tr>';

    } catch (e) {
        console.error(e);
        document.getElementById('inactiveTableBody').innerHTML =
            '<tr><td colspan="9" class="text-center py-4 text-danger">Failed to load data.</td></tr>';
    }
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
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('inactiveTable', 'inactive-customers'));

loadReport();
</script>
@endpush