@extends('layouts.seller.app')

@section('title', 'GST Report')

@section('seller-content')
<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">GST & Invoice Report</h4>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <label>Period</label>
        <select id="dateRange" class="form-select" onchange="loadReport()">
             <option value="1">Today</option>
            <option value="7">Last 7 Days</option>
            <option value="30" selected>Last 30 Days</option>
            <option value="90">Last 90 Days</option>
            <option value="365">Last 365 Days</option>
        </select>
    </div>
</div>

<!-- Summary Cards -->
<div class="row" id="summaryCards">
    <!-- Populated by JS -->
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Invoice Details</h5>
                <button class="btn btn-primary btn-sm" onclick="exportToCSV()">
                    <i class="ri-file-download-line align-bottom me-1"></i> Export to CSV
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle" id="gstTable">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice Date</th>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Product</th>
                                <th>HSN/SAC</th>
                                <th>Qty</th>
                                <th>Taxable Value</th>
                                <th>GST %</th>
                                
                                <th>Total Tax</th>
                                <th>Total Value</th>
                            </tr>
                        </thead>
                        <tbody id="gstTableBody">
                            <tr><td colspan="12" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div> Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    let reportData = [];

    document.addEventListener('DOMContentLoaded', function() {
        loadReport();
    });

    function loadReport() {
        const range = document.getElementById('dateRange').value;
        const tbody = document.getElementById('gstTableBody');
        tbody.innerHTML = '<tr><td colspan="12" class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></td></tr>';
        
        fetch(`{{ route('seller.reports.gst.data') }}?range=${range}`)
            .then(res => res.json())
            .then(data => {
                reportData = data.rows;
                
                // Render Summary
                const summaryHtml = `
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6>Total Revenue</h6>
                                <h3>₹${data.summary.total_revenue.toLocaleString('en-IN')}</h3>
                                <small>${data.summary.total_invoices} Invoices</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h6>Taxable Value</h6>
                                <h3>₹${data.summary.total_taxable.toLocaleString('en-IN')}</h3>
                                <small>Base Amount</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <h6>Total Tax (GST)</h6>
                                <h3>₹${data.summary.total_tax.toLocaleString('en-IN')}</h3>
                                <small>CGST: ₹${data.summary.total_cgst} | SGST: ₹${data.summary.total_sgst}</small>
                            </div>
                        </div>
                    </div>
                `;
                document.getElementById('summaryCards').innerHTML = summaryHtml;

                // Render Table
                if (!data.rows.length) {
                    tbody.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">No GST data found for this period.</td></tr>';
                    return;
                }

                let rowsHtml = '';
                data.rows.forEach(row => {
                    const cgst = (row.tax_amount / 2).toFixed(2);
                    const sgst = (row.tax_amount / 2).toFixed(2);
                    
                    rowsHtml += `
                        <tr>
                            <td>${new Date(row.invoice_date).toLocaleDateString()}</td>
                            <td>#${row.order_id}</td>
                            <td>${row.customer}<br><small class="text-muted">${row.email}</small></td>
                            <td>${row.product}<br><small class="text-muted">SKU: ${row.sku || '-'}</small></td>
                            <td>${row.hsn_code || '-'}</td>
                            <td>${row.quantity}</td>
                            <td>₹${parseFloat(row.taxable_amount).toFixed(2)}</td>
                            <td>${row.tax_percent}%</td>
                           
                            <td>₹${parseFloat(row.tax_amount).toFixed(2)}</td>
                            <td><strong>₹${parseFloat(row.subtotal).toFixed(2)}</strong></td>
                        </tr>
                    `;
                });
                tbody.innerHTML = rowsHtml;
            })
            .catch(err => {
                console.error(err);
                tbody.innerHTML = '<tr><td colspan="12" class="text-center text-danger">Error loading data.</td></tr>';
            });
    }

    function exportToCSV() {
        if (!reportData.length) return alert('No data to export');
        
        let csvContent = "data:text/csv;charset=utf-8,";
        csvContent += "Invoice Date,Order ID,Customer,Product,HSN/SAC,Qty,Taxable Value,GST %,CGST,SGST,Total Tax,Total Value\n";
        
        reportData.forEach(row => {
            const date = new Date(row.invoice_date).toLocaleDateString();
            const customer = `"${row.customer}"`;
            const product = `"${row.product}"`;
            const cgst = (row.tax_amount / 2).toFixed(2);
            const sgst = (row.tax_amount / 2).toFixed(2);
            
            const rowArr = [
                date, row.order_id, customer, product, row.hsn_code || '', 
                row.quantity, row.taxable_amount, row.tax_percent, 
                cgst, sgst, row.tax_amount, row.subtotal
            ];
            csvContent += rowArr.join(",") + "\n";
        });
        
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "GST_Report.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>
@endpush
