@extends('layouts.main')
@section('content')
@include('layouts.partials._header')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Target Gifts List</h3>
                <a href="{{ route('admin.target-gifts.create') }}" class="btn btn-primary">Add New Target</a>
            </div>
            <div class="card-body">
                <table class="table table-striped" id="gifts-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Target Amount</th>
                            <th>Gift Name</th>
                            <th>Gift Image</th>  {{-- ✅ Added --}}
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
    var table = $('#gifts-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('admin.target-gifts.datatable') }}",
        columns: [
            { data: 'id' },
            { data: 'target_amount' },
            { data: 'gift_name' },
            { data: 'gift_image', orderable: false },  {{-- ✅ Added --}}
            { data: 'status' },
            { data: 'action', orderable: false }
        ]
    });

    $(document).on('click', '.delete-btn', function() {
        let id = $(this).data('id');
        if (confirm('Delete this target?')) {
            $.ajax({
                url: "{{ url('admin/target-gifts') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function() { table.ajax.reload(); }
            });
        }
    });
});
</script>
@endpush