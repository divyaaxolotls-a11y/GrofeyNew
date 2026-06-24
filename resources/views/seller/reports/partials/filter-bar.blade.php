{{--
    Shared filter bar for all report pages.
    Usage: @include('seller.reports.partials.filter-bar', [
        'showStatus'      => true,   // order status dropdown
        'showPayment'     => true,   // payment method dropdown
        'showDays'        => true,   // unsold days dropdown
        'showStockFilter' => true,   // stock filter + threshold
        'showInactiveDays'=> true,   // inactive customer days
    ])
--}}

<div class="card mb-4 shadow-sm border-0">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end flex-wrap">

            {{-- Period Preset --}}
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">
                    <i class="ti ti-calendar me-1"></i>Period
                </label>
                <select class="form-select form-select-sm" id="rangeSelect" style="min-width:140px">
                     <option value="1">Today</option>
                    <option value="7">Last 7 days</option>
                    <option value="30" selected>Last 30 days</option>
                    <option value="90">Last 90 days</option>
                    <option value="365">Last year</option>
                    <option value="custom">Custom range</option>
                </select>
            </div>

            {{-- Custom From --}}
            <div class="col-auto d-none" id="customFrom">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">From</label>
                <input type="date" class="form-control form-control-sm" id="fromDate">
            </div>

            {{-- Custom To --}}
            <div class="col-auto d-none" id="customTo">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">To</label>
                <input type="date" class="form-control form-control-sm" id="toDate">
            </div>

            @if(!empty($showStatus))
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Status</label>
                <select class="form-select form-select-sm" id="statusFilter" style="min-width:140px">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="returned">Returned</option>
                </select>
            </div>
            @endif

            @if(!empty($showPayment))
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Payment</label>
                <select class="form-select form-select-sm" id="paymentFilter" style="min-width:130px">
                    <option value="">All methods</option>
                    <option value="COD">COD</option>
                    <option value="Online">Online</option>
                    <option value="Wallet">Wallet</option>
                </select>
            </div>
            @endif

            @if(!empty($showDays))
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Unsold for (days)</label>
                <select class="form-select form-select-sm" id="daysFilter" style="min-width:140px">
                    <option value="30">30 days</option>
                    <option value="60">60 days</option>
                    <option value="90">90 days</option>
                </select>
            </div>
            @endif

            @if(!empty($showInactiveDays))
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Inactive since (days)</label>
                <select class="form-select form-select-sm" id="inactiveDaysFilter" style="min-width:150px">
                    <option value="30">30 days</option>
                    <option value="60" selected>60 days</option>
                    <option value="90">90 days</option>
                    <option value="180">180 days</option>
                </select>
            </div>
            @endif

            @if(!empty($showStockFilter))
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Stock filter</label>
                <select class="form-select form-select-sm" id="stockFilter" style="min-width:140px">
                    <option value="all">All products</option>
                    <option value="low">Low stock</option>
                    <option value="out">Out of stock</option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label form-label-sm fw-semibold text-muted mb-1">Low stock ≤</label>
                <input type="number" class="form-control form-control-sm" id="thresholdInput"
                       value="10" min="1" style="width:75px">
            </div>
            @endif

            {{-- Apply --}}
            <div class="col-auto">
                <label class="form-label form-label-sm mb-1 d-block" style="visibility:hidden">_</label>
                <button class="btn btn-primary btn-sm px-3" id="applyFilterBtn">
                    <i class="ti ti-refresh me-1"></i>Apply
                </button>
            </div>

            {{-- Export --}}
            <div class="col-auto ms-auto">
                <label class="form-label form-label-sm mb-1 d-block" style="visibility:hidden">_</label>
                <button class="btn btn-outline-secondary btn-sm" id="exportCsvBtn">
                    <i class="ti ti-download me-1"></i>Export CSV
                </button>
            </div>

        </div>
    </div>
</div>

<script>
/* ── Filter helpers shared by every report page ── */
document.getElementById('rangeSelect')?.addEventListener('change', function () {
    const custom = this.value === 'custom';
    document.getElementById('customFrom')?.classList.toggle('d-none', !custom);
    document.getElementById('customTo')?.classList.toggle('d-none', !custom);
});

function getFilterParams() {
    const range  = document.getElementById('rangeSelect')?.value;
    const params = {};

    if (range === 'custom') {
        params.from = document.getElementById('fromDate')?.value ?? '';
        params.to   = document.getElementById('toDate')?.value ?? '';
    } else {
        params.range = range ?? '30';
    }

    const status = document.getElementById('statusFilter')?.value;
    if (status) params.status = status;

    const payment = document.getElementById('paymentFilter')?.value;
    if (payment) params.payment_type = payment;

    const days = document.getElementById('daysFilter')?.value;
    if (days) params.days = days;

    const inactiveDays = document.getElementById('inactiveDaysFilter')?.value;
    if (inactiveDays) params.days = inactiveDays;

    const stockFilter = document.getElementById('stockFilter')?.value;
    if (stockFilter) params.filter = stockFilter;

    const threshold = document.getElementById('thresholdInput')?.value;
    if (threshold) params.threshold = threshold;

    return params;
}

// function exportTableToCSV(tableId, filename) {
//     const table = document.getElementById(tableId);
//     if (!table) { alert('No table to export'); return; }
//     const rows = [...table.rows].map(row =>
//         [...row.cells].map(c => '"' + c.innerText.replace(/\n/g,' ').replace(/"/g,'""') + '"').join(',')
//     );
//     const blob = new Blob([rows.join('\n')], { type: 'text/csv' });
//     const a    = Object.assign(document.createElement('a'), {
//         href: URL.createObjectURL(blob),
//         download: filename + '_' + new Date().toISOString().slice(0,10) + '.csv'
//     });
//     a.click();
// }

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) { alert('No table to export'); return; }

    // 1. Process rows and cells
    const csvContent = [...table.rows].map(row => {
        return [...row.cells].map(c => {
            // Clean text: remove newlines, trim, and escape double quotes
            let data = c.innerText.replace(/\n/g, ' ').trim();
            data = data.replace(/"/g, '""');
            return `"${data}"`; // Wrap in quotes for Excel column safety
        }).join(','); // Explicit comma separation
    }).join('\r\n'); // Explicit row separation (CRLF)

    // 2. Add UTF-8 BOM (\uFEFF) to fix symbol encoding issues (竄ヶ)
    const BOM = '\uFEFF';
    const blob = new Blob([BOM + csvContent], { type: 'text/csv;charset=utf-8;' });
    
    // 3. Create and trigger download link
    const a = Object.assign(document.createElement('a'), {
        href: URL.createObjectURL(blob),
        download: filename + '_' + new Date().toISOString().slice(0, 10) + '.csv'
    });

    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}
</script>