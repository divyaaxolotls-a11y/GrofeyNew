@extends('layouts.main')

@section('header_data')
    @php
        $page_title = 'Delivery Time Slots';
        $page_pretitle = 'Management';
    @endphp
@endsection

@section('content')
@include('layouts.partials._header')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Time Slots List</h3>
                <a href="{{ route('admin.time-slots.create') }}" class="btn btn-primary">Add Time Slot</a>
            </div>
            <div class="card-body">
                <table class="table table-striped" id="slots-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <!--<th>Store</th>-->
                            <th>Time Window</th>
                            <th>Max Orders</th> <!-- Added Column -->
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(document).ready(function() {
    var table = $('#slots-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('admin.time-slots.datatable') }}",
        columns: [
            { data: 'id', name: 'id' },
            { data: 'title', name: 'title' }, // Changed from 'name'
            // { data: 'store', name: 'store' }, // Added Store info
            { data: 'time', name: 'time', orderable: false }, // Combined start/end time
            { data: 'max_orders', name: 'max_orders' }, // Added Max Orders
            { data: 'status', name: 'is_active' }, // Database column is 'is_active'
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']]
    });

    $(document).on('click', '.delete-btn', function() {
        let id = $(this).data('id');
        if (confirm('Are you sure you want to delete this time slot?')) {
            $.ajax({
                url: "{{ url('admin/time-slots') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    table.ajax.reload();
                    // Optional: use a toastr or alert for success
                }
            });
        }
    });
});
</script>
@endpush