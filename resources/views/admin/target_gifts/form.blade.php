@extends('layouts.main')
@section('content')
@include('layouts.partials._header')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-body">
                {{-- ✅ enctype is required for file upload --}}
                <form action="{{ isset($gift) ? route('admin.target-gifts.update', $gift->id) : route('admin.target-gifts.store') }}"
                      method="POST" enctype="multipart/form-data">
                    @csrf
                    @if(isset($gift)) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label">Target Spend Amount (₹)</label>
                        <input type="number" step="0.01" name="target_amount" class="form-control"
                               value="{{ $gift->target_amount ?? '' }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Gift Name</label>
                        <input type="text" name="gift_name" class="form-control"
                               value="{{ $gift->gift_name ?? '' }}" placeholder="e.g. Free Travel Bag" required>
                    </div>

                    {{-- ✅ Image Upload Field --}}
                    <div class="mb-3">
                        <label class="form-label">Gift Image</label>
                        <input type="file" name="gift_image" class="form-control" accept="image/*">

                        {{-- Show existing image on Edit --}}
                        @if(isset($gift) && $gift->gift_image)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $gift->gift_image) }}"
                                     height="80" style="border-radius:6px; border:1px solid #ddd; padding:3px;">
                                <small class="text-muted d-block mt-1">Upload a new file to replace the current image.</small>
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active"   {{ (isset($gift) && $gift->status == 'active')   ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ (isset($gift) && $gift->status == 'inactive') ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Target</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection