{{-- resources/views/seller/reports/unsold-products.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Unsold Products Report')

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
.ns-badge   { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.old-badge  { background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.status-active   { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.status-inactive { background:#f3f4f6; color:#6b7280; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-package-off me-2 text-danger"></i>Unsold Products Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Products that have not been sold within the selected period
            </p>
        </div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2" id="lastUpdated" style="font-size:12px">
            <i class="ti ti-clock me-1"></i>Loading…
        </span>
    </div>

    {{-- Days filter --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label mb-1" style="font-size:12px;font-weight:600">Not sold in last</label>
                    <select class="form-select form-select-sm" id="daysSelect" style="width:140px">
                         <option value="1">Today</option>
                        <option value="7">7 days</option>
                        <option value="15">15 days</option>
                        <option value="30" selected>30 days</option>
                        <option value="60">60 days</option>
                        <option value="90">90 days</option>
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
        <div class="col-6 col-md-4">
            <div class="rpt-card">
                <div class="rc-label">Total Unsold Products</div>
                <div class="rc-val text-danger" id="m-total">—</div>
                <div class="rc-sub" id="m-sub">In selected period</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Never Sold</div>
                <div class="rc-val" style="color:#ef4444" id="m-never">—</div>
                <div class="rc-sub">No sale ever recorded</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Sold Before Cutoff</div>
                <div class="rc-val" style="color:#f59e0b" id="m-old">—</div>
                <div class="rc-sub">Had sales but not recently</div>
            </div>
        </div>
    </div>

    {{-- Chart --}}
    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-danger"></i>Never Sold vs Previously Sold
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="unsoldDonut"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-clock-off text-warning"></i>Products by Days Since Last Sale (Top 10)
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="daysChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Unsold products table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-table me-1 text-muted"></i>Unsold Products List
            </span>
            <button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">
                <i class="ti ti-download me-1"></i>Export CSV
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="unsoldTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Product Name</th>
                            <th>Status</th>
                            <th>Created On</th>
                            <th>Last Sold</th>
                            <th class="text-center">Days Unsold</th>
                            <th class="text-center">Label</th>
                        </tr>
                    </thead>
                    <tbody id="unsoldTableBody">
                        <tr><td colspan="7" class="text-center py-5 text-muted">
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
const DATA_URL = '{{ route("seller.reports.unsold-products.data") }}';

let donutChart = null, daysChart = null;

async function loadReport() {
    document.getElementById('unsoldTableBody').innerHTML =
        '<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const days = document.getElementById('daysSelect').value;
        const res  = await fetch(`${DATA_URL}?days=${days}`);
        const d    = await res.json();

        const neverSold = d.unsoldProducts.filter(p => p.last_sold === 'Never').length;
        const oldSold   = d.unsoldProducts.filter(p => p.last_sold !== 'Never').length;

        // Metrics
        document.getElementById('m-total').textContent = d.summary.total_products;
        document.getElementById('m-never').textContent = d.summary.never_sold;
        document.getElementById('m-old').textContent   = oldSold;
        let periodText = (days == "1") ? "Today (Last 24 hrs)" : `last ${days} days`;
        document.getElementById('m-sub').textContent   = `Not sold in ${periodText}`;
        // document.getElementById('m-sub').textContent   = `Not sold in last ${days} days`;
        document.getElementById('lastUpdated').innerHTML =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // Donut chart
        if (donutChart) donutChart.destroy();
        donutChart = new Chart(document.getElementById('unsoldDonut'), {
            type: 'doughnut',
            data: {
                labels: ['Never Sold', 'Previously Sold'],
                datasets: [{
                    data: [neverSold, oldSold],
                    backgroundColor: ['#ef4444', '#f59e0b'],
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

        // Days since last sale bar (only products that were sold before)
        const withDays = d.unsoldProducts
            .filter(p => p.last_sold !== 'Never' && typeof p.days_unsold === 'number')
            .sort((a, b) => b.days_unsold - a.days_unsold)
            .slice(0, 10);

        if (daysChart) daysChart.destroy();
        daysChart = new Chart(document.getElementById('daysChart'), {
            type: 'bar',
            data: {
                labels: withDays.map(p => p.name.length > 22 ? p.name.slice(0,22)+'…' : p.name),
                datasets: [{
                    label: 'Days Since Last Sale',
                    data: withDays.map(p => p.days_unsold),
                    backgroundColor: '#f59e0b',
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
        document.getElementById('unsoldTableBody').innerHTML =
            d.unsoldProducts.length
            ? d.unsoldProducts.map((p, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${p.name}</td>
                    <td>
                        <span class="${p.status === 'active' ? 'status-active' : 'status-inactive'}">
                            ${p.status}
                        </span>
                    </td>
                    <td class="text-muted" style="font-size:12px">${p.created_at}</td>
                    <td class="text-muted" style="font-size:12px">${p.last_sold}</td>
                    <td class="text-center">
                        ${p.days_unsold === 'N/A' ? '<span class="text-muted">N/A</span>' : `<strong>${p.days_unsold}</strong>`}
                    </td>
                    <td class="text-center">
                        <span class="${p.last_sold === 'Never' ? 'ns-badge' : 'old-badge'}">
                            ${p.last_sold === 'Never' ? 'Never Sold' : 'Stale'}
                        </span>
                    </td>
                </tr>`).join('')
            : '<tr><td colspan="7" class="text-center py-5 text-muted">No unsold products found 🎉</td></tr>';

    } catch (e) {
        console.error(e);
        document.getElementById('unsoldTableBody').innerHTML =
            '<tr><td colspan="7" class="text-center py-4 text-danger">Failed to load data.</td></tr>';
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
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('unsoldTable', 'unsold-products'));

loadReport();
</script>
@endpush