@extends('layouts.main')
@section('content')
@include('layouts.partials._header')
<div class="page-body">
    <div class="container-xl">

      

        {{-- Add / Edit Form --}}
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">{{ isset($editRecord) ? 'Edit Pincode' : 'Add Pincode Delivery Charge' }}</h3>
            </div>
            <div class="card-body">
                <form action="{{ isset($editRecord) ? route('admin.pincode-delivery.update', $editRecord->id) : route('admin.pincode-delivery.store') }}"
                      method="POST">
                    @csrf
                    @if(isset($editRecord)) @method('PUT') @endif

                    <div class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">Pincode <span class="text-danger">*</span></label>
                            <input type="text" name="pincode" class="form-control"
                                maxlength="10" required
                                value="{{ old('pincode', $editRecord->pincode ?? '') }}"
                                placeholder="411001">
                            @error('pincode')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control"
                                value="{{ old('city', $editRecord->city ?? '') }}"
                                placeholder="Pune">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Normal Charge (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="normal_charge" class="form-control"
                                min="0" step="0.01" required
                                value="{{ old('normal_charge', $editRecord->normal_charge ?? '') }}"
                                placeholder="19">
                            @error('normal_charge')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Quick Charge (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="quick_charge" class="form-control"
                                min="0" step="0.01" required
                                value="{{ old('quick_charge', $editRecord->quick_charge ?? '') }}"
                                placeholder="49">
                            @error('quick_charge')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        {{-- NEW: Price --}}
                        <div class="col-md-2">
                            <label class="form-label">Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="price" class="form-control"
                                min="0" step="0.01" required
                                value="{{ old('price', $editRecord->price ?? '') }}"
                                placeholder="99">
                            @error('price')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                {{ isset($editRecord) ? 'Update' : 'Add Pincode' }}
                            </button>
                            @if(isset($editRecord))
                                <a href="{{ route('admin.pincode-delivery.index') }}"
                                   class="btn btn-secondary">Cancel</a>
                            @endif
                        </div>
                    </div>

                </form>
            </div>
        </div>

        {{-- List Table --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pincode Delivery Charges</h3>
            </div>
            <div class="card-body">
                <table class="table table-striped" id="pincode-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pincode</th>
                            <th>City</th>
                            <th>Normal Charge</th>
                            <th>Quick Charge</th>
                            <th>Price</th> {{-- NEW --}}
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $record)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $record->pincode }}</td>
                            <td>{{ $record->city ?? '-' }}</td>
                            <td>₹ {{ number_format($record->normal_charge, 2) }}</td>
                            <td>₹ {{ number_format($record->quick_charge, 2) }}</td>
                            <td>₹ {{ number_format($record->price, 2) }}</td> {{-- NEW --}}
                            <td>
                                <a href="{{ route('admin.pincode-delivery.edit', $record->id) }}"
                                   class="btn btn-sm btn-warning">Edit</a>

                                <form action="{{ route('admin.pincode-delivery.destroy', $record->id) }}"
                                      method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete this pincode?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No pincodes added yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Pagination --}}
                @if($records->hasPages())
                    <div class="mt-3">{{ $records->links() }}</div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection