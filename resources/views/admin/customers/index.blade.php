@extends('layouts.admin.app', ['page' => $menuAdmin['customers']['active'] ?? ""])

@section('title', __('labels.customers'))

@section('header_data')
    @php
        $page_title = __('labels.customers');
        $page_pretitle = __('labels.list');
    @endphp
@endsection

@php
    $breadcrumbs = [
        ['title' => __('labels.home'), 'url' => route('admin.dashboard')],
        ['title' => __('labels.customers'), 'url' => null],
    ];
@endphp

@section('admin-content')
    <div class="row row-cards">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">{{ __('labels.customers') }} </h3>
                        <x-breadcrumb :items="$breadcrumbs"/>
                    </div>
                    <div class="card-actions">
                        <div class="row g-2">
                            <div class="col-auto">
                                <button class="btn btn-outline-primary" id="refresh">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                         stroke-linecap="round" stroke-linejoin="round"
                                         class="icon icon-tabler icons-tabler-outline icon-tabler-refresh">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4"/>
                                        <path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/>
                                    </svg>
                                    {{ __('labels.refresh') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-table">
                    <div class="row w-full p-3">
                        <x-datatable id="customers-table" :columns="$columns"
                                     route="{{ route('admin.customers.datatable') }}"
                                     :options="['order' => [[0, 'desc']], 'pageLength' => 10]"/>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
      <div class="modal modal-blur fade" id="walletModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Wallet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="walletForm">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="custID">
                        <div class="mb-3">
                            <label class="form-label text-primary">Customer: <strong id="custName"></strong></label>
                            <label class="form-label mt-2">Action Type</label>
                            <select name="type" class="form-select">
                                <option value="add">Add Money (+)</option>
                                <option value="deduct">Remove Money (-)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount</label>
                            <input type="number" step="0.01" class="form-control" name="amount" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary w-full">Apply Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('refresh')?.addEventListener('click', function () {
            window.LaravelDataTables && window.LaravelDataTables['customers-table'] && window.LaravelDataTables['customers-table'].draw(false);
        });
        
         // Open Wallet Modal
        $(document).on('click', '.add-wallet-btn', function() {
            $('#custID').val($(this).data('id'));
            $('#custName').text($(this).data('name'));
            $('#walletModal').modal('show');
        });

        // Submit Wallet Changes
        $('#walletForm').on('submit', function(e) {
            e.preventDefault();
            const btn = $(this).find('button[type="submit"]');
            btn.prop('disabled', true).text('Processing...');
            $.ajax({
                url: "{{ route('admin.customers.manage-wallet') }}",
                method: "POST",
                data: $(this).serialize(),
                headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
                success: function(res) {
                    alert(res.message);
                    location.reload();
                },
                error: function(xhr) {
                    alert(xhr.responseJSON.message || "Error occurred");
                    btn.prop('disabled', false).text('Apply Changes');
                }
            });
        });

        // Toggle Status
       // Toggle Status Logic
        // $(document).on('click', '.toggle-status-btn', function() {
        //     const id = $(this).data('id');
        //     console.log(id);
        //     const btn = $(this);
            
        //     // Confirm first
        //     if(confirm('Are you sure you want to change this customer status?')) {
        //         btn.prop('disabled', true); // Prevent double clicks
                
        //         $.ajax({
        //             url: "{{ route('admin.customers.toggle-status') }}",
        //             method: "POST",
        //             data: { user_id: id }, // We only send the ID now
        //             headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')},
        //             success: function(res) {
        //                 // Refresh the table or the page
        //                 window.LaravelDataTables['customers-table'].draw(false);
        //                 // Optional: alert(res.message); 
        //             },
        //             error: function() {
        //                 alert('Failed to update status');
        //                 btn.prop('disabled', false);
        //             }
        //         });
        //     }
        // });
        
        // $(document).on('click', '.toggle-status-btn', function() {
        //     const id = $(this).data('id');
        //     const currentStatus = $(this).data('status');
        //     const btn = $(this);
        
        //     const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
        //     const actionText = newStatus === 'active' ? 'activate' : 'deactivate';
        
        //     if (confirm('Are you sure you want to ' + actionText + ' this customer?')) {
        //         btn.prop('disabled', true);
        
        //         $.ajax({
        //             url: "{{ route('admin.customers.toggle-status') }}",
        //             method: "POST",
        //             data: { user_id: id },
        //             headers: {
        //                 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        //             },
        //             success: function(res) {
        //                 window.LaravelDataTables['customers-table'].draw(false);
        //                 location.reload(); 
        //             },
        //             error: function() {
        //                 alert('Failed to update status');
        //                 btn.prop('disabled', false);
        //             }
        //         });
        //     }
        // });
        
        $(document).on('click', '.toggle-status-btn', function() {
            const id = $(this).data('id');
            const currentStatus = $(this).data('status');
            const btn = $(this);
        
            // Determine text for the confirmation box
            const actionText = (currentStatus === 'active') ? 'deactivate' : 'activate';
        
            if (confirm('Are you sure you want to ' + actionText + ' this customer?')) {
                btn.prop('disabled', true);
        
                $.ajax({
                    url: "{{ route('admin.customers.toggle-status') }}",
                    method: "POST",
                    data: { 
                        user_id: id 
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        console.log('Update successful:', res);
                        // Force a hard refresh from the server
                        window.location.reload(true); 
                    },
                    error: function(xhr) {
                        console.error('Update failed:', xhr);
                        alert('Failed to update status');
                        btn.prop('disabled', false);
                    }
                });
            }
        });
    </script>
@endpush
