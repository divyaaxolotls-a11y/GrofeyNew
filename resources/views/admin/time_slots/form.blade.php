@extends('layouts.main')

@section('header_data')
    @php
        $page_title = isset($slot) ? 'Edit Time Slot' : 'Create Time Slot';
        $page_pretitle = 'Time Management';
    @endphp
@endsection

@section('content')
@include('layouts.partials._header')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-body">
                <form action="{{ isset($slot) ? route('admin.time-slots.update', $slot->id) : route('admin.time-slots.store') }}" method="POST">
                    @csrf
                    @if(isset($slot)) @method('PUT') @endif
                    
                    <div class="mb-3">
                        <label class="form-label">Slot Title</label>
                        <!-- Updated name from 'name' to 'title' -->
                        <input type="text" name="title" class="form-control" value="{{ $slot->title ?? '' }}" placeholder="e.g. Morning Session" required>
                    </div>

                    <div class="row">
                        <div class="mb-3">
    <label class="form-label">Slot Type</label>
    <select name="type" class="form-select">
        <option value="normal" {{ (isset($slot) && $slot->type == 'normal') ? 'selected' : '' }}>Normal</option>
        <option value="quick" {{ (isset($slot) && $slot->type == 'quick') ? 'selected' : '' }}>Quick</option>
    </select>
</div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Time</label>
                            <!-- Updated name from 'from' to 'start_time' -->
                            <input type="time" name="start_time" class="form-control" value="{{ $slot->start_time ?? '' }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Time</label>
                            <!-- Updated name from 'to' to 'end_time' -->
                            <input type="time" name="end_time" class="form-control" value="{{ $slot->end_time ?? '' }}" required>
                        </div>
                    </div>
<div class="mb-3" id="amount_div" style="display:none">
    <label class="form-label">Quick Delivery Amount (₹)</label>
    <input type="number" name="amount" class="form-control" value="{{ $slot->amount ?? 0 }}" min="0" step="0.01">
</div>
                    <div class="mb-3">
                        <label class="form-label">Max Orders (0 for No Limit)</label>
                        <!-- Added max_orders field -->
                        <input type="number" name="max_orders" class="form-control" value="{{ $slot->max_orders ?? 0 }}" min="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <!-- Updated name from 'status' to 'is_active' and values to 1/0 -->
                        <select name="is_active" class="form-select">
                            <option value="1" {{ (isset($slot) && $slot->is_active == 1) ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (isset($slot) && $slot->is_active == 0) ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('admin.time-slots.index') }}" class="btn btn-link">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script') 
<script>
function toggleAmountField() {
    const type = document.querySelector('select[name="type"]').value;
    document.getElementById('amount_div').style.display = type === 'quick' ? 'block' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    toggleAmountField();
    document.querySelector('select[name="type"]').addEventListener('change', toggleAmountField);
});
</script>
@endpush