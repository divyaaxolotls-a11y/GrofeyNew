@extends('layouts.seller.app', ['page' => 'stock'])

@section('seller-content')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Stock Management</h3>
            </div>
            <div class="card-body">
                <!--<x-datatable id="stock-table" :columns="$columns"-->
                <!--             route="{{ route('seller.stock.datatable') }}"-->
                <!--             :options="['order' => [[3, 'asc']]]"/>-->
                <x-datatable id="stock-table" :columns="$columns"
                     route="{{ route('seller.stock.datatable') }}"
                     :options="[
                        'order' => [[3, 'asc']],
                        'serverSide' => true,
                        'processing' => true
                     ]"/>
            </div>
        </div>
    </div>
</div>

<!-- Quick Edit Modal -->
<div class="modal modal-blur fade" id="modal-stock-edit" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body">
                <div class="modal-title">Update Stock</div>
                <div id="product-name-display" class="mb-2 fw-bold text-primary"></div>
                <input type="hidden" id="edit-variant-id">
                <div class="mb-3">
                    <label class="form-label">New Stock Quantity</label>
                    <input type="number" class="form-control" id="new-stock-val" min="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link link-secondary me-auto" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="save-stock-btn">Save Changes</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.edit-stock-btn', function() {
    let id = $(this).data('id');
    let stock = $(this).data('stock');
    let name = $(this).data('product');

    $('#edit-variant-id').val(id);
    $('#new-stock-val').val(stock);
    $('#product-name-display').text(name);
    $('#modal-stock-edit').modal('show');
});

$('#save-stock-btn').on('click', function() {
    let id = $('#edit-variant-id').val();
    let stock = $('#new-stock-val').val();

    $.ajax({
        url: "{{ route('seller.stock.update') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            id: id,
            stock: stock
        },
        success: function(response) {
            $('#modal-stock-edit').modal('hide');
            $('#stock-table').DataTable().ajax.reload();
            alert(response.message);
        }
    });
});
</script>
@endpush