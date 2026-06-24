{{-- resources/views/seller/reports/customer.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Customer Report')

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
.rpt-card .rc-sub {
    font-size: 12px;
    color: #9ca3af;
    margin-top: 5px;
}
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
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-users me-2 text-primary"></i>Customer Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Track active, repeat, and top-spending customers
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
        <div class="col-6 col-md-3 col-xl">
            <div class="rpt-card">
                <div class="rc-label">Total Customers</div>
                <div class="rc-val" id="m-total">—</div>
                <div class="rc-sub">In selected period</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #10b981">
                <div class="rc-label" style="color:#10b981">New</div>
                <div class="rc-val" style="color:#10b981" id="m-new">—</div>
                <div class="rc-sub">First time buyers</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #6366f1">
                <div class="rc-label" style="color:#6366f1">Repeat</div>
                <div class="rc-val" style="color:#6366f1" id="m-repeat">—</div>
                <div class="rc-sub">3+ orders</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Top Spender</div>
                <div class="rc-val" style="font-size:18px;color:#f59e0b" id="m-top">—</div>
                <div class="rc-sub">Highest order value</div>
            </div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="rpt-card" style="border-top:3px solid #3b82f6">
                <div class="rc-label" style="color:#3b82f6">Avg Order Value</div>
                <div class="rc-val" style="color:#3b82f6;font-size:22px" id="m-aov">—</div>
                <div class="rc-sub">Per order average</div>
            </div>
        </div>
    </div>

    {{-- Charts row --}}
    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-primary"></i>New vs Repeat Customers
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-trophy text-primary"></i>Top 10 Customers by Spending
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="topChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Top customers table --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold"><i class="ti ti-star me-1 text-warning"></i>Top Customers</span>
            <div>
                <button class="btn btn-sm btn-outline-primary me-2" id="targetReportBtn" data-bs-toggle="modal" data-bs-target="#targetReportModal">
                    <i class="ti ti-target me-1"></i>Target Report
                </button>
                <button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">
                    <i class="ti ti-download me-1"></i>Export CSV
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="customerTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th class="text-center">Orders</th>
                            <th>Total Spent</th>
                            <th>Last Order</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody id="topTableBody">
                        <tr><td colspan="8" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2"></div>Loading…
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Repeat customers table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <span class="fw-semibold"><i class="ti ti-refresh me-1 text-primary"></i>Repeat Customers</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th class="text-center">Orders</th>
                            <th>Total Spent</th>
                            <th>Last Order</th>
                        </tr>
                    </thead>
                    <tbody id="repeatTableBody">
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2"></div>Loading…
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Target Report Modal --}}
    <div class="modal fade" id="targetReportModal" tabindex="-1" aria-labelledby="targetReportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title" id="targetReportModalLabel"><i class="ti ti-target text-primary me-2"></i>Customer Target Report</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Customer</th>
                                    <th>Total Spent</th>
                                    <th>Achieved Targets</th>
                                    <th>Next Target Progress</th>
                                </tr>
                            </thead>
                            <tbody id="targetTableBody">
                                <tr><td colspan="4" class="text-center py-5 text-muted">
                                    <div class="spinner-border spinner-border-sm me-2"></div>Loading…
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
const DATA_URL = '{{ route("seller.reports.customers.data") }}';
const fmt = n => '₹' + Number(n ?? 0).toLocaleString('en-IN', { maximumFractionDigits: 0 });

let typeChart = null, topChart = null;

async function loadReport() {
    try {
        const qs  = new URLSearchParams(getFilterParams()).toString();
        const res = await fetch(`${DATA_URL}?${qs}`);
        const d   = await res.json();

        // Metrics
        document.getElementById('m-total').textContent  = d.summary.total;
        document.getElementById('m-new').textContent    = d.summary.new;
        document.getElementById('m-repeat').textContent = d.summary.repeat;
        document.getElementById('m-top').textContent    = d.summary.top_spender;
        document.getElementById('m-aov').textContent    = fmt(d.summary.avg_order_val);
        document.getElementById('lastUpdated').innerHTML =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // Donut: new vs repeat
        if (typeChart) typeChart.destroy();
        typeChart = new Chart(document.getElementById('typeChart'), {
            type: 'doughnut',
            data: {
                labels: ['New', 'Repeat'],
                datasets: [{
                    data: [d.summary.new, d.summary.repeat],
                    backgroundColor: ['#10b981', '#6366f1'],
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

        // Bar: top 10 by spending
        if (topChart) topChart.destroy();
        topChart = new Chart(document.getElementById('topChart'), {
            type: 'bar',
            data: {
                labels: d.topCustomers.map(c => c.name),
                datasets: [{
                    label: 'Total Spent',
                    data: d.topCustomers.map(c => c.total_spent),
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

        // Top customers table
        document.getElementById('topTableBody').innerHTML =
            d.topCustomers.length
            ? d.topCustomers.map((c, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${c.name}</td>
                    <td class="text-muted">${c.email}</td>
                    <td class="text-muted">${c.phone}</td>
                    <td class="text-center">${c.order_count}</td>
                    <td class="fw-semibold text-success">${fmt(c.total_spent)}</td>
                    <td class="text-muted" style="font-size:12px">${c.last_order}</td>
                    <td><span class="badge ${c.type === 'repeat' ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success'}">${c.type}</span></td>
                </tr>`).join('')
            : '<tr><td colspan="8" class="text-center py-4 text-muted">No data found</td></tr>';

        // Repeat customers table
        document.getElementById('repeatTableBody').innerHTML =
            d.repeatCustomers.length
            ? d.repeatCustomers.map((c, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${c.name}</td>
                    <td class="text-muted">${c.email}</td>
                    <td class="text-center fw-bold text-primary">${c.order_count}</td>
                    <td class="fw-semibold text-success">${fmt(c.total_spent)}</td>
                    <td class="text-muted" style="font-size:12px">${c.last_order}</td>
                </tr>`).join('')
            : '<tr><td colspan="6" class="text-center py-4 text-muted">No repeat customers found</td></tr>';

        // Target Report Table
                // Target Report Table
        document.getElementById('targetTableBody').innerHTML =
            d.customerData && d.customerData.length
            ? d.customerData.sort((a,b) => b.total_spent - a.total_spent).map(c => `
                <tr>
                    <td class="ps-3">
                        <div class="fw-semibold">${c.name}</div>
                        <div class="text-muted" style="font-size:12px">${c.email}</div>
                    </td>
                    <td class="fw-semibold text-success">${fmt(c.total_spent)}</td>
                    <td>
                        ${c.achieved_gifts && c.achieved_gifts.length > 0 
                            ? `<span class="badge bg-success-subtle text-success me-1 mb-1">
                                     <i class="ti ti-gift me-1"></i>${c.achieved_gifts[c.achieved_gifts.length - 1].gift_name}
                              </span>`
                            : '<span class="text-muted" style="font-size:12px">None yet</span>'}
                    </td>
                    <td style="width: 30%;">
                        ${c.next_gift 
                            ? `
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px">
                                <span>${c.next_gift.gift_name} (${fmt(c.next_gift.target_amount)})</span>
                                <span class="fw-bold">${c.progress_percent || 0}%</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar ${(c.progress_percent || 0) >= 100 ? 'bg-success' : 'bg-primary'}" role="progressbar" style="width: ${c.progress_percent || 0}%" aria-valuenow="${c.progress_percent || 0}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="text-muted mt-1" style="font-size:11px">Needs ${fmt(c.amount_needed || 0)} more</div>
                            `
                            : '<span class="badge bg-success">All Targets Achieved!</span>'}
                    </td>
                </tr>
            `).join('')
            : '<tr><td colspan="4" class="text-center py-4 text-muted">No data found</td></tr>';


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

// function exportTableToCSV(tableId, filename) {
//     const rows = [...document.querySelectorAll(`#${tableId} tr`)];
//     const csv  = rows.map(r => [...r.querySelectorAll('th,td')].map(c => `"${c.innerText}"`).join(',')).join('\n');
//     const a    = Object.assign(document.createElement('a'), {
//         href: 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv),
//         download: filename + '.csv',
//     });
//     a.click();
// }

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    // 1. Get all rows
    const rows = Array.from(table.querySelectorAll('tr'));
    
    // 2. Map rows to CSV format
    const csvContent = rows.map(row => {
        const cells = Array.from(row.querySelectorAll('th, td'));
        return cells.map(cell => {
            let data = cell.innerText.replace(/\n/g, ' ').trim();
            data = data.replace(/"/g, '""'); 
            return `"${data}"`;
        }).join(','); // Ensure there is a comma between every cell
    }).join('\r\n'); // Ensure there is a proper newline between every row

    // 3. THE MAGIC FIX: Add the UTF-8 BOM (\uFEFF)
    // This tells Excel/WPS: "Hey! This file is UTF-8, show the symbols correctly!"
    const BOM = '\uFEFF';
    const blob = new Blob([BOM + csvContent], { type: 'text/csv;charset=utf-8;' });
    
    // 4. Trigger Download
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);
    link.setAttribute("href", url);
    link.setAttribute("download", filename + ".csv");
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
document.getElementById('applyFilterBtn')?.addEventListener('click', loadReport);
// document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('customerTable', 'customer-report'));
// This will make BOTH the main table button and any other export button work
document.addEventListener('click', function(e) {
    // Check if the clicked element is the main Export button
    if (e.target.closest('#exportCsvBtn')) {
        exportTableToCSV('customerTable', 'top-customers-report');
    }
    
    // If you add an Export button for the Target Modal, give it a unique ID:
    if (e.target.closest('#exportTargetCsvBtn')) {
        exportTableToCSV('targetTable', 'target-progress-report');
    }
});
loadReport();
</script>
@endpush
