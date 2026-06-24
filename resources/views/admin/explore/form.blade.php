@extends('layouts.admin.app')

@section('title', isset($explore) ? 'Edit Explore' : 'Create Explore')

@section('admin-content')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-body">
                <!-- If $explore exists, use update route; else use store route -->
                <form id="explore-form" 
                      action="{{ isset($explore) ? route('admin.explore.update', $explore->id) : route('admin.explore.store') }}" 
                      method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label">Explore Image</label>
                        @if(isset($explore))
                            <div class="mb-2">
                                <img src="{{ $explore->explore_image }}" width="150" class="img-thumbnail">
                            </div>
                        @endif
                        <input type="file" name="explore_image" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" 
                                    {{ (isset($explore) && $explore->category_id == $category->id) ? 'selected' : '' }}>
                                    {{ $category->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="public" {{ (isset($explore) && $explore->status == 'public') ? 'selected' : '' }}>Public</option>
                            <option value="non_public" {{ (isset($explore) && $explore->status == 'non_public') ? 'selected' : '' }}>Non-Public</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@if(session('success'))
    <div class="alert alert-important alert-success alert-dismissible" role="alert">
        <div class="d-flex">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="icon alert-icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path d="M5 12l5 5l10 -10" /></svg>
            </div>
            <div>
                {{ session('success') }}
            </div>
        </div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
    </div>
@endif