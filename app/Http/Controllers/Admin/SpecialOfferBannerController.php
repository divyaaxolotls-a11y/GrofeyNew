<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpecialOfferBanner;
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;

class SpecialOfferBannerController extends Controller
{
    public function index(): View
    {
        $columns = [
            ['data' => 'id', 'name' => 'id', 'title' => 'ID'],
            ['data' => 'banner_image', 'name' => 'banner_image', 'title' => 'Banner'],
            ['data' => 'status', 'name' => 'status', 'title' => 'Status'],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];
        return view('admin.special_offer.index', compact('columns'));
    }

    public function create(): View {
        return view('admin.special_offer.form');
    }

    // public function store(Request $request) {
    //     $request->validate(['banner_image' => 'required|image|max:2048']);
    //     $banner = SpecialOfferBanner::create(['status' => $request->has('status') ? 1 : 0]);
    //     if ($request->hasFile('banner_image')) {
    //         $banner->addMediaFromRequest('banner_image')->toMediaCollection('banner_image');
    //     }
    //     return redirect()->route('admin.special-offer.index')->with('success', 'Banner Created');
    // }

    public function store(Request $request)
    {
        $request->validate([
            'banner_image' => 'required|image|max:2048',
        ]);
    
        // If switch is checked, it sends 'public', otherwise we use 'non_public'
        $status = $request->status == 'public' ? 'public' : 'non_public';
    
        $banner = SpecialOfferBanner::create([
            'status' => $status,
        ]);
    
        if ($request->hasFile('banner_image')) {
            $banner->addMediaFromRequest('banner_image')->toMediaCollection('banner_image');
        }
    
        return redirect()->route('admin.special-offer.index')->with('success', 'Banner created!');
    }

    public function edit($id): View {
        $banner = SpecialOfferBanner::findOrFail($id);
        return view('admin.special_offer.form', compact('banner'));
    }

    // public function update(Request $request, $id) {
    //     $banner = SpecialOfferBanner::findOrFail($id);
    //     $banner->update(['status' => $request->has('status') ? 1 : 0]);
    //     if ($request->hasFile('banner_image')) {
    //         $banner->clearMediaCollection('banner_image');
    //         $banner->addMediaFromRequest('banner_image')->toMediaCollection('banner_image');
    //     }
    //     return redirect()->route('admin.special-offer.index')->with('success', 'Banner Updated');
    // }
    
    public function update(Request $request, $id)
{
    $banner = SpecialOfferBanner::findOrFail($id);

    // If switch is checked, it sends 'public', otherwise we use 'non_public'
    $status = $request->status == 'public' ? 'public' : 'non_public';

    $banner->update([
        'status' => $status,
    ]);

    if ($request->hasFile('banner_image')) {
        $banner->clearMediaCollection('banner_image');
        $banner->addMediaFromRequest('banner_image')->toMediaCollection('banner_image');
    }

    return redirect()->route('admin.special-offer.index')->with('success', 'Banner updated!');
}


    public function destroy($id): JsonResponse {
        $banner = SpecialOfferBanner::findOrFail($id);
        $banner->delete();
        return ApiResponseType::sendJsonResponse(true, 'Deleted', []);
    }

    public function getBanners(Request $request): JsonResponse {
        $banners = SpecialOfferBanner::orderBy('id', 'desc')->get();
        return response()->json([
            'draw' => intval($request->draw ?? 1),
            'recordsTotal' => SpecialOfferBanner::count(),
            'recordsFiltered' => $banners->count(),
            'data' => $banners->map(function ($row) {
                return [
                    'id' => $row->id,
                    'banner_image' => '<img src="' . $row->banner_image_url . '" width="80" class="rounded">',
                    'status' => $row->status ? '<span class="badge bg-success">ON</span>' : '<span class="badge bg-danger">OFF</span>',
                    'action' => '<a href="' . route('admin.special-offer.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                 <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                ];
            }),
        ]);
    }
    
     public function datatable(Request $request): JsonResponse
    {
        $query = SpecialOfferBanner::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $banners = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => SpecialOfferBanner::count(),
            'recordsFiltered' => $banners->count(),
            'data' => $banners->map(function ($row) {
                return [
                    'id' => $row->id,
                    'banner_image' => '<img src="' . ($row->getFirstMediaUrl('banner_image') ?: asset('assets/theme/img/placeholder.png')) . '" width="80" class="rounded">',
                    // 'status' => '<span class="badge bg-blue-lt">' . $row->status . '</span>',
                    'status' => $row->status == 'public' 
                    ? '<span class="badge bg-success text-white">ON</span>' 
                    : '<span class="badge bg-danger text-white">OFF</span>',
                    'created_at' => $row->created_at->format('Y-m-d'),
                    'action' => '<a href="' . route('admin.special-offer.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                 <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                ];
            }),
        ]);
    }
}