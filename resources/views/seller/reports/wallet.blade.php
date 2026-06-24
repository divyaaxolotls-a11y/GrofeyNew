{{-- resources/views/seller/reports/wallet.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Wallet & Cashback Report')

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
    font-size: 26px;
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
.type-credit { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.type-debit  { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-wallet me-2 text-primary"></i>Wallet & Cashback Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Track wallet credits, debits, cashback, and reward history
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
            <div class="rpt-card" style="border-top:3px solid #10b981">
                <div class="rc-label" style="color:#10b981">Total Credits</div>
                <div class="rc-val" style="color:#10b981;font-size:22px" id="m-credits">—</div>
                <div class="rc-sub">Money received</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Total Debits</div>
                <div class="rc-val" style="color:#ef4444;font-size:22px" id="m-debits">—</div>
                <div class="rc-sub">Money withdrawn / used</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Net Balance</div>
                <div class="rc-val" style="color:#6366f1;font-size:22px" id="m-balance">—</div>
                <div class="rc-sub">Credits minus debits</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Transactions</div>
                <div class="rc-val" style="color:#f59e0b" id="m-txn">—</div>
                <div class="rc-sub">Total in period</div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-trending-up text-primary"></i>Daily Credits vs Debits
                </div>
                <div style="position:relative;height:240px">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-primary"></i>Credits vs Debits Split
                </div>
                <div style="position:relative;height:240px">
                    <canvas id="splitChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Transactions table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-receipt me-1 text-muted"></i>Transaction History
            </span>
            <!--<button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">-->
            <!--    <i class="ti ti-download me-1"></i>Export CSV-->
            <!--</button>-->
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="walletTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody id="walletTableBody">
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
const DATA_URL = '{{ route("seller.reports.wallet.data") }}';
const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });

let trendChart = null, splitChart = null;

async function loadReport() {
    document.getElementById('walletTableBody').innerHTML =
        '<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const qs  = new URLSearchParams(getFilterParams()).toString();
        const res = await fetch(`${DATA_URL}?${qs}`);
        const d   = await res.json();

        // Metrics
        document.getElementById('m-credits').textContent = fmt(d.summary.total_credits);
        document.getElementById('m-debits').textContent  = fmt(d.summary.total_debits);
        document.getElementById('m-balance').textContent = fmt(d.summary.net_balance);
        document.getElementById('m-txn').textContent     = d.summary.transactions;
        document.getElementById('lastUpdated').innerHTML =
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
                        label: 'Credits',
                        data: sorted.map(t => t.credits),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16,185,129,.1)',
                        fill: true,
                        tension: .4,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                    {
                        label: 'Debits',
                        data: sorted.map(t => t.debits),
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239,68,68,.07)',
                        fill: true,
                        tension: .4,
                        pointRadius: 3,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } },
            },
        });

        // Split donut
        if (splitChart) splitChart.destroy();
        splitChart = new Chart(document.getElementById('splitChart'), {
            type: 'doughnut',
            data: {
                labels: ['Credits', 'Debits'],
                datasets: [{
                    data: [d.summary.total_credits, d.summary.total_debits],
                    backgroundColor: ['#10b981', '#ef4444'],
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

        // Table
        document.getElementById('walletTableBody').innerHTML =
            d.rows.length
            ? d.rows.map((r, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td style="font-size:12px">${r.date}</td>
                    <td>
                        <span class="${r.type === 'credit' ? 'type-credit' : 'type-debit'}">
                            ${r.type}
                        </span>
                    </td>
                    <td class="fw-semibold ${r.type === 'credit' ? 'text-success' : 'text-danger'}">
                        ${r.type === 'credit' ? '+' : '-'}${fmt(r.amount)}
                    </td>
                    <td class="text-muted" style="font-size:12px">${r.description}</td>
                    <td class="text-muted" style="font-size:12px">${r.reference}</td>
                </tr>`).join('')
            : '<tr><td colspan="6" class="text-center py-5 text-muted">No transactions found in this period</td></tr>';

    } catch (e) {
        console.error(e);
        document.getElementById('walletTableBody').innerHTML =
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
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('walletTable', 'wallet-report'));

loadReport();
</script>
@endpush