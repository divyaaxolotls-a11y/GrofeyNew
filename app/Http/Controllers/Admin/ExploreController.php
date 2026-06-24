<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Explore;
use App\Models\Category; // Added Category Import
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;

class ExploreController extends Controller
{
    public function index(): View
    {
        $columns = [
            ['data' => 'id', 'name' => 'id', 'title' => 'ID'],
            ['data' => 'explore_image', 'name' => 'explore_image', 'title' => 'Image'],
            ['data' => 'category', 'name' => 'category', 'title' => 'Category'], // Added Category Column
            ['data' => 'status', 'name' => 'status', 'title' => 'Status'],
            ['data' => 'created_at', 'name' => 'created_at', 'title' => 'Created At'],
            ['data' => 'action', 'name' => 'action', 'title' => 'Action', 'orderable' => false, 'searchable' => false],
        ];

        return view('admin.explore.index', compact('columns'));
    }

    public function create(): View
    {
        $categories = Category::all(); // Fetch categories for the dropdown
        return view('admin.explore.form', compact('categories'));
    }

    public function store_old(Request $request)
    {
        $request->validate([
            'explore_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            // 'explore_image' => 'required|image|max:5120', // Remove mimes check temporarily
            'status' => 'required|in:public,non_public',
            'category_id' => 'required|exists:categories,id', // Validate category exists
        ]);

        $explore = Explore::create([
            'status' => $request->status,
            'category_id' => $request->category_id // Save category_id
        ]);

        if ($request->hasFile('explore_image')) {
            $explore->addMediaFromRequest('explore_image')->toMediaCollection('explore_image');
        }

        return redirect()->route('admin.explore.index')->with('success', 'Explore content created successfully!');
    }


public function store(Request $request)
{
    $request->validate([
        'status' => 'required|in:public,non_public',
        'category_id' => 'required|exists:categories,id',
    ]);

    $explore = Explore::create([
        'status' => $request->status,
        'category_id' => $request->category_id
    ]);

    // COMMENT THIS OUT TEMPORARILY TO TEST
     if ($request->hasFile('explore_image')) {
       $explore->addMediaFromRequest('explore_image')->toMediaCollection('explore_image');
    }
    

    return redirect()->route('admin.explore.index')->with('success', 'Explore content created successfully with image!');
}


    public function edit($id): View
    {
        $explore = Explore::findOrFail($id);
        $categories = Category::all(); // Fetch categories for the dropdown
        return view('admin.explore.form', compact('explore', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $explore = Explore::findOrFail($id);
        $request->validate([
            'explore_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'required|in:public,non_public',
            'category_id' => 'required|exists:categories,id', // Validate category
        ]);

        $explore->update([
            'status' => $request->status,
            'category_id' => $request->category_id // Update category_id
        ]);

        if ($request->hasFile('explore_image')) {
            $explore->addMediaFromRequest('explore_image')->toMediaCollection('explore_image');
        }

        return redirect()->route('admin.explore.index')->with('success', 'Explore content updated successfully!');
    }

    public function destroy($id): JsonResponse
    {
        $explore = Explore::findOrFail($id);
        $explore->clearMediaCollection('explore_image');
        $explore->delete();

        return ApiResponseType::sendJsonResponse(
            success: true,
            message: 'Deleted successfully',
            data: []
        );
    }

    public function getExplores(Request $request): JsonResponse
    {
        try {
            $query = Explore::with('category'); // Eager load category relationship

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $explores = $query->orderBy('id', 'desc')->get();

            return response()->json([
                'draw' => intval($request->draw ?? 1),
                'recordsTotal' => Explore::count(),
                'recordsFiltered' => $explores->count(),
                'data' => $explores->map(function ($row) {
                    return [
                        'id' => $row->id,
                        'explore_image' => '<img src="' . ($row->explore_image ?: asset('assets/theme/img/placeholder.png')) . '" width="50" class="rounded">',
                        'category' => $row->category?->title ?? '-', // Show Category Name
                        'status' => '<span class="badge bg-blue-lt">' . $row->status . '</span>',
                        'created_at' => $row->created_at?->format('Y-m-d') ?? '-',
                        'action' => '<a href="' . route('admin.explore.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                     <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                    ];
                }),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}