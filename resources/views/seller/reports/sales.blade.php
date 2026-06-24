@extends('layouts.seller.app')

@section('title', 'Sales Report')

@section('content')
<div class="container-fluid mt-5">

   <div class="row mb-3">

    <div class="col-md-2">
        <select id="range" class="form-control">
            <option value="1">Today</option>
            <option value="7">Last 7 Days</option>
            <option value="30" selected>Last 30 Days</option>
            <option value="90">Last 90 Days</option>
            <option value="365">Last 1 Year</option>
        </select>
    </div>

    <div class="col-md-3">
        <input type="date" id="from_date" class="form-control">
    </div>

    <div class="col-md-3">
        <input type="date" id="to_date" class="form-control">
    </div>

    <div class="col-md-2">
        <button class="btn btn-primary" onclick="loadSalesReport()">
            Filter
        </button>
    </div>

</div>

    <div class="row mb-4">

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h6>Total Sales</h6>
                    <h3 id="totalSales">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h6>Total Orders</h6>
                    <h3 id="totalOrders">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h6>Total Products Sold</h6>
                    <h3 id="totalProducts">0</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <h6>Average Order</h6>
                    <h3 id="avgOrder">0</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Date Wise Sales --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5>Date Wise Sales</h5>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Orders</th>
                    <th>Qty</th>
                    <th>Sales</th>
                </tr>
                </thead>
                <tbody id="dateWiseTable"></tbody>
            </table>
        </div>
    </div>

    {{-- Product Wise Sales --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5>Product Wise Sales</h5>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Qty Sold</th>
                    <th>Sales</th>
                </tr>
                </thead>
                <tbody id="productWiseTable"></tbody>
            </table>
        </div>
    </div>

    {{-- Customer Wise Sales --}}
    <div class="card mb-4">
        <div class="card-header">
            <h5>Customer Wise Sales</h5>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Orders</th>
                    <th>Sales</th>
                </tr>
                </thead>
                <tbody id="customerWiseTable"></tbody>
            </table>
        </div>
    </div>

    {{-- Detailed Orders --}}
    <div class="card">
        <div class="card-header">
            <h5>Detailed Orders</h5>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Qty</th>
                    <th>Amount</th>
                    <th>Payment</th>
                </tr>
                </thead>
                <tbody id="ordersTable"></tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>

function loadSalesReport()
{
   $.get("{{ route('seller.reports.sales.data') }}",
{
    range: $('#range').val(),
    from: $('#from_date').val(),
    to: $('#to_date').val()
},
    function(response)
    {
        $('#totalSales').text(response.summary.total_sales);
        $('#totalOrders').text(response.summary.total_orders);
        $('#totalProducts').text(response.summary.total_products_sold);
        $('#avgOrder').text(response.summary.average_order_value);

        // Date Wise
        let dateRows = '';

        response.dateWiseSales.forEach(function(item){

            dateRows += `
                <tr>
                    <td>${item.date}</td>
                    <td>${item.orders}</td>
                    <td>${item.qty_sold}</td>
                    <td>${item.sales_amount}</td>
                </tr>
            `;
        });

        $('#dateWiseTable').html(dateRows);

        // Product Wise
        let productRows = '';

        response.productWiseSales.forEach(function(item){

            productRows += `
                <tr>
                    <td>${item.product_name}</td>
                    <td>${item.category}</td>
                    <td>${item.brand}</td>
                    <td>${item.qty_sold}</td>
                    <td>${item.sales_amount}</td>
                </tr>
            `;
        });

        $('#productWiseTable').html(productRows);

        // Customer Wise
        let customerRows = '';

        response.customerSales.forEach(function(item){

            customerRows += `
                <tr>
                    <td>${item.customer_name}</td>
                    <td>${item.email}</td>
                    <td>${item.orders}</td>
                    <td>${item.sales_amount}</td>
                </tr>
            `;
        });

        $('#customerWiseTable').html(customerRows);

        // Orders
        let orderRows = '';

        response.orders.forEach(function(item){

            orderRows += `
                <tr>
                    <td>${item.date}</td>
                    <td>${item.order_id}</td>
                    <td>${item.customer}</td>
                    <td>${item.product}</td>
                    <td>${item.category}</td>
                    <td>${item.brand}</td>
                    <td>${item.qty}</td>
                    <td>${item.amount}</td>
                    <td>${item.payment_method}</td>
                </tr>
            `;
        });

        $('#ordersTable').html(orderRows);
    });
}

// $(document).ready(function () {

//     let today = new Date().toISOString().split('T')[0];

//     $('#to_date').val(today);

//     let last30 = new Date();
//     last30.setDate(last30.getDate() - 30);

//     $('#from_date').val(last30.toISOString().split('T')[0]);

//     loadSalesReport();
// });

// $(document).ready(function () {
//     // Jab Range change ho, toh Manual Dates ko reset kar dein
//     $('#range').on('change', function() {
//         $('#from_date').val('');
//         $('#to_date').val('');
//         loadSalesReport();
//     });

//     // Jab manual date select ho, toh Range ko 'custom' ya khali kar dein
//     $('#from_date, #to_date').on('change', function() {
//         $('#range').val(''); // Range dropdown ko reset karein
//     });

//     loadSalesReport(); // Initial load
// });

$(document).ready(function () {
    // 1. Initial Dates set karein (Today)
    let today = new Date().toISOString().split('T')[0];
    $('#to_date').val(today);

    // 2. Jab Range Dropdown change ho
    $('#range').on('change', function() {
        let rangeValue = $(this).val();
        let targetDate = new Date();

        if (rangeValue != "") {
            // Din minus karein based on selection
            let daysToSubtract = parseInt(rangeValue);
            
            // Agar "Today" select kiya hai (value 1), toh 0 din minus honge
            if (daysToSubtract === 1) {
                targetDate.setDate(targetDate.getDate());
            } else {
                targetDate.setDate(targetDate.getDate() - daysToSubtract);
            }

            // 'From Date' box mein value bharein
            let fromDateStr = targetDate.toISOString().split('T')[0];
            $('#from_date').val(fromDateStr);
            $('#to_date').val(today); // 'To Date' hamesha aaj rahegi range selection mein
        }

        loadSalesReport(); // Data load karein
    });

    // 3. Agar user manually Date change kare, toh Range dropdown clear kar dein
    $('#from_date, #to_date').on('change', function() {
        // User ne apni marzi ki date chuni hai, toh preset range hatado
        $('#range').val(''); 
    });

    // Pehli baar page load hone par default "Last 30 Days" ke hisaab se date bharein
    $('#range').trigger('change');
});
</script>
@endpush