@extends('layouts.admin.app', ['page' => 'explore'])

@section('title', 'Explore Management')

@section('header_data')
    @php
        $page_title = 'Explore';
        $page_pretitle = __('labels.admin') . " " . __('labels.management');
    @endphp
@endsection

@php
    $breadcrumbs = [
        ['title' => __('labels.home'), 'url' => route('admin.dashboard')],
        ['title' => 'Explore', 'url' => null],
    ];
@endphp

@section('admin-content')
<div class="page-body">
    <div class="row row-deck row-cards">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Explore List</h3>
                    <x-breadcrumb :items="$breadcrumbs"/>
                </div>

                <div class="card-header">
                    <div class="row g-2">
                        <!-- Status Filter -->
                        <div class="col-auto">
                            <select class="form-select" id="statusFilter">
                                <option value="">{{ __('labels.all_status') }}</option>
                                <option value="public">Public</option>
                                <option value="non_public">Non-Public</option>
                            </select>
                        </div>

                        <!-- Create Button -->
                        <div class="col-auto">
                            <a href="{{ route('admin.explore.create') }}" class="btn btn-primary">
                                Add Explore Content
                            </a>
                        </div>

                        <!-- Refresh Button -->
                        <div class="col-auto">
                            <button class="btn btn-outline-primary" id="refresh-table">Refresh</button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Manual DataTable -->
                    <table class="table table-striped" id="explore-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Category</th> <!-- Add this line -->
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

    // Initialize DataTable
    var table = $('#explore-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.explore.datatable') }}",
            data: function(d) {
                d.status = $('#statusFilter').val(); // send filter to server
            }
        },
        columns: [
            { data: 'id', name: 'id' },
            { data: 'explore_image', name: 'explore_image', orderable: false, searchable: false },
            { data: 'category', name: 'category' }, // Add this line
            { data: 'status', name: 'status' },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        pageLength: 10
    });

    // Status Filter Logic
    $('#statusFilter').on('change', function() {
        table.ajax.reload();
    });

    // Refresh Logic
    $('#refresh-table').on('click', function() {
        $('#statusFilter').val('');
        table.ajax.reload();
    });

    // Delete Logic
    $(document).on('click', '.delete-btn', function(e) {
        e.preventDefault();
        let id = $(this).data('id');
        if (confirm('Are you sure you want to delete this explore content?')) {
            $.ajax({
                url: "{{ url('admin/explore') }}/" + id,
                type: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function(response) {
                    table.ajax.reload();
                    alert(response.message);
                }
            });
        }
    });

});
</script>
@endpush