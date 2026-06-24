{{-- resources/views/seller/reports/stock.blade.php --}}
@extends('layouts.seller.app')

@section('title', 'Stock Report')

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
.badge-in    { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.badge-low   { background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
.badge-out   { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Page header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-1 fw-bold">
                <i class="ti ti-box me-2 text-primary"></i>Stock Report
            </h4>
            <p class="text-muted mb-0" style="font-size:13px">
                Monitor inventory levels — in stock, low stock, and out of stock variants
            </p>
        </div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2" id="lastUpdated" style="font-size:12px">
            <i class="ti ti-clock me-1"></i>Loading…
        </span>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label mb-1" style="font-size:12px;font-weight:600">Low Stock Threshold</label>
                    <input type="number" class="form-control form-control-sm" id="thresholdInput"
                           value="10" min="1" style="width:100px">
                </div>
                <div class="col-auto">
                    <label class="form-label mb-1" style="font-size:12px;font-weight:600">Filter</label>
                    <select class="form-select form-select-sm" id="filterSelect" style="width:140px">
                        <option value="all">All Variants</option>
                        <option value="low">Low Stock Only</option>
                        <option value="out">Out of Stock</option>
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
            <div class="rpt-card">
                <div class="rc-label">Total Variants</div>
                <div class="rc-val" id="m-total">—</div>
                <div class="rc-sub">All product variants</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #10b981">
                <div class="rc-label" style="color:#10b981">In Stock</div>
                <div class="rc-val" style="color:#10b981" id="m-in">—</div>
                <div class="rc-sub">Above threshold</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #f59e0b">
                <div class="rc-label" style="color:#f59e0b">Low Stock</div>
                <div class="rc-val" style="color:#f59e0b" id="m-low">—</div>
                <div class="rc-sub">At or below threshold</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="rpt-card" style="border-top:3px solid #ef4444">
                <div class="rc-label" style="color:#ef4444">Out of Stock</div>
                <div class="rc-val" style="color:#ef4444" id="m-out">—</div>
                <div class="rc-sub">Zero quantity</div>
            </div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-chart-donut-3 text-primary"></i>Stock Status Split
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="stockDonut"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="chart-panel h-100">
                <div class="cp-title">
                    <i class="ti ti-alert-triangle text-warning"></i>Top 10 Low Stock Products
                </div>
                <div style="position:relative;height:220px">
                    <canvas id="lowStockChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Stock table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
            <span class="fw-semibold">
                <i class="ti ti-table me-1 text-muted"></i>Stock Inventory
            </span>
            <button class="btn btn-sm btn-outline-secondary" id="exportCsvBtn">
                <i class="ti ti-download me-1"></i>Export CSV
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0" id="stockTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Product</th>
                            <th>Variant</th>
                            <th>SKU</th>
                            <th class="text-center">Stock Qty</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Action</th>
                        </tr>
                    </thead>
                    <tbody id="stockTableBody">
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <div class="spinner-border spinner-border-sm me-2"></div>Loading…
                        </td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<!-- Quick Edit Stock Modal -->
<div class="modal modal-blur fade" id="modal-stock-edit" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="modal-title fw-bold">Update Stock</div>
                <div id="edit-product-name" class="mb-2 text-primary small"></div>
                <input type="hidden" id="edit-variant-id">
                <div class="mb-3">
                    <label class="form-label">New Stock Quantity</label>
                    <input type="number" class="form-control" id="new-stock-val" min="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-stock-btn">Update</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
const DATA_URL = '{{ route("seller.reports.stock.data") }}';

let donutChart = null, lowChart = null;

async function loadReport() {
    document.getElementById('stockTableBody').innerHTML =
        '<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading…</td></tr>';

    try {
        const params = {
            threshold: document.getElementById('thresholdInput').value,
            filter:    document.getElementById('filterSelect').value,
        };
        const res = await fetch(`${DATA_URL}?${new URLSearchParams(params)}`);
        const d   = await res.json();

        // Metrics
        document.getElementById('m-total').textContent = d.summary.total_variants;
        document.getElementById('m-in').textContent    = d.summary.in_stock;
        document.getElementById('m-low').textContent   = d.summary.low_stock;
        document.getElementById('m-out').textContent   = d.summary.out_of_stock;
        document.getElementById('lastUpdated').innerHTML =
            '<i class="ti ti-clock me-1"></i>Updated ' + new Date().toLocaleTimeString();

        // Donut
        if (donutChart) donutChart.destroy();
        donutChart = new Chart(document.getElementById('stockDonut'), {
            type: 'doughnut',
            data: {
                labels: ['In Stock', 'Low Stock', 'Out of Stock'],
                datasets: [{
                    data: [d.summary.in_stock, d.summary.low_stock, d.summary.out_of_stock],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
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

        // Low stock bar chart — top 10 lowest
        const lowItems = [...d.variants]
            .filter(v => v.stock > 0 && v.status === 'low_stock')
            .sort((a, b) => a.stock - b.stock)
            .slice(0, 10);

        if (lowChart) lowChart.destroy();
        lowChart = new Chart(document.getElementById('lowStockChart'), {
            type: 'bar',
            data: {
                labels: lowItems.map(v => (v.product_name + (v.variant !== 'Default' ? ' - ' + v.variant : '')).slice(0, 25)),
                datasets: [{
                    label: 'Stock Qty',
                    data: lowItems.map(v => v.stock),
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
        document.getElementById('stockTableBody').innerHTML =
            d.variants.length
            ? d.variants.map((v, i) => `
                <tr>
                    <td class="ps-3 text-muted">${i + 1}</td>
                    <td class="fw-semibold">${v.product_name ?? '—'}</td>
                    <td class="text-muted">${v.variant}</td>
                    <td class="text-muted" style="font-size:12px">${v.sku ?? '—'}</td>
                    <td class="text-center fw-bold ${v.stock === 0 ? 'text-danger' : v.status === 'low_stock' ? 'text-warning' : 'text-success'}">
                        ${v.stock}
                    </td>
                    <td class="text-center">
                        <span class="${v.status === 'in_stock' ? 'badge-in' : v.status === 'low_stock' ? 'badge-low' : 'badge-out'}">
                            ${v.status.replace('_', ' ')}
                        </span>
                    </td>
                    <td class="text-end pe-3">
                        <button class="btn btn-sm btn-icon btn-outline-primary edit-stock-btn" 
                                data-id="${v.id}" 
                                data-name="${v.product_name} (${v.variant})" 
                                data-stock="${v.stock}">
                            <i class="ti ti-edit"></i>
                        </button>
                    </td>
                </tr>`).join('')
            : '<tr><td colspan="6" class="text-center py-5 text-muted">No variants found</td></tr>';

    } catch (e) {
        console.error(e);
        document.getElementById('stockTableBody').innerHTML =
            '<tr><td colspan="6" class="text-center py-4 text-danger">Failed to load data.</td></tr>';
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
document.getElementById('exportCsvBtn')?.addEventListener('click', () => exportTableToCSV('stockTable', 'stock-report'));

loadReport();
// Handle Edit Button Click
$(document).on('click', '.edit-stock-btn', function() {
    const id = $(this).data('id');
    const name = $(this).data('name');
    const stock = $(this).data('stock');

    $('#edit-variant-id').val(id);
    $('#edit-product-name').text(name);
    $('#new-stock-val').val(stock);
    $('#modal-stock-edit').modal('show');
});

// Handle Save Button Click
$('#save-stock-btn').on('click', function() {
    const btn = $(this);
    const id = $('#edit-variant-id').val();
    const stock = $('#new-stock-val').val();

    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    $.ajax({
        url: "{{ route('seller.stock.update') }}", // Using the existing StockController route
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            id: id,
            stock: stock
        },
        success: function(response) {
            $('#modal-stock-edit').modal('hide');
            loadReport(); // Reload the report data to reflect changes
            // Optional: Show a success toast/alert
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON.message || 'Could not update stock'));
        },
        complete: function() {
            btn.prop('disabled', false).text('Update');
        }
    });
});
</script>
@endpush