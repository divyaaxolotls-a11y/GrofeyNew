@extends('layouts.admin.app', ['page' => 'special-offer'])

@section('title', 'Special Offer Banner Management')

@section('header_data')
    @php
        $page_title = 'Special Offer Banners';
        $page_pretitle = __('labels.admin') . " " . __('labels.management');
    @endphp
@endsection

@php
    $breadcrumbs = [
        ['title' => __('labels.home'), 'url' => route('admin.dashboard')],
        ['title' => 'Special Offer Banners', 'url' => null],
    ];
@endphp

@section('admin-content')
<div class="page-body">
    <div class="row row-deck row-cards">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Banner List</h3>
                    <x-breadcrumb :items="$breadcrumbs"/>
                </div>

                <div class="card-header">
                    <div class="row g-2">
                        <div class="col-auto">
                            <select class="form-select" id="statusFilter">
                                <option value="">{{ __('labels.all_status') }}</option>
                                <option value="public">Public (On)</option>
                                <option value="non_public">Non-Public (Off)</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('admin.special-offer.create') }}" class="btn btn-primary">
                                Add Special Offer Banner
                            </a>
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-outline-primary" id="refresh-table">Refresh</button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <table class="table table-striped" id="banner-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Banner Image</th>
                                <th>Status</th>
                                <th>Created At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(document).ready(function() {
    var table = $('#banner-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.special-offer.datatable') }}", // Updated route name
            data: function(d) {
                d.status = $('#statusFilter').val();
            }
        },
        columns: [
            { data: 'id', name: 'id' },
            { data: 'banner_image', name: 'banner_image', orderable: false, searchable: false },
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']]
    });

    $('#statusFilter').on('change', function() { table.ajax.reload(); });
    $('#refresh-table').on('click', function() { $('#statusFilter').val(''); table.ajax.reload(); });

    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        if (confirm('Are you sure you want to delete this banner?')) {
            $.ajax({
                url: "{{ url('admin/special-offer') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    table.ajax.reload();
                    alert("Deleted successfully");
                }
            });
        }
    });
});
</script>
@endpush