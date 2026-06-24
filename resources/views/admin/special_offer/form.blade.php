@extends('layouts.admin.app', ['page' => 'special-offer'])

@section('title', isset($banner) ? 'Edit Banner' : 'Add Banner')

@section('admin-content')
<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ isset($banner) ? 'Edit Special Offer Banner' : 'Add Special Offer Banner' }}</h3>
            </div>
            <div class="card-body">
                <form action="{{ isset($banner) ? route('admin.special-offer.update', $banner->id) : route('admin.special-offer.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if(isset($banner)) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label">Banner Image</label>
                        <input type="file" name="banner_image" class="form-control">
                        @if(isset($banner))
                            <div class="mt-2">
                                <img src="{{ $banner->getFirstMediaUrl('banner_image') }}" width="200" class="rounded border">
                            </div>
                        @endif
                    </div>

                    <!--<div class="mb-3">-->
                    <!--    <label class="form-label">Status</label>-->
                    <!--    <select name="status" class="form-select">-->
                    <!--        <option value="public" {{ (isset($banner) && $banner->status == 'public') ? 'selected' : '' }}>Public (On)</option>-->
                    <!--        <option value="non_public" {{ (isset($banner) && $banner->status == 'non_public') ? 'selected' : '' }}>Non-Public (Off)</option>-->
                    <!--    </select>-->
                    <!--</div>-->
                    
                    <div class="mb-3">
                        <label class="form-label">Status (On/Off)</label>
                        <label class="form-check form-switch">
                            <!-- Hidden input ensures a value is sent even if the switch is OFF -->
                            <input type="hidden" name="status" value="non_public">
                            
                            <input class="form-check-input" type="checkbox" name="status" value="public" 
                                   {{ (isset($banner) && $banner->status == 'public') ? 'checked' : (!isset($banner) ? 'checked' : '') }}>
                            
                            <span class="form-check-label">Toggle to turn Banner ON or OFF</span>
                        </label>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary">Save Banner</button>
                        <a href="{{ route('admin.special-offer.index') }}" class="btn btn-link">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection