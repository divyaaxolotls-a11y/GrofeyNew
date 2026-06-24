<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\OutletResource;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class OutletApiController extends Controller
{
    /**
     * Get all outlets for the authenticated user.
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated', 'data' => []], 401);
        }

        $outlets = $user->outlets()->orderBy('is_default', 'desc')->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Outlets retrieved successfully',
            'data' => OutletResource::collection($outlets)
        ]);
    }
    
    
    
    public function show($id): JsonResponse
{
    $user = Auth::user();
    $outlet = $user->outlets()->find($id);

    if (!$outlet) {
        return response()->json(['success' => false, 'message' => 'Outlet not found'], 404);
    }

    return response()->json([
        'success' => true,
        'message' => 'Outlet retrieved successfully',
        'data' => new OutletResource($outlet)
    ]);
}

    /**
     * Create a new outlet.
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated', 'data' => []], 401);
        }

        $validator = Validator::make($request->all(), [
            'shop_name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gst_number' => 'nullable|string|max:255',
            'address_line1' => 'required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            'zipcode' => 'required|string|max:20',
            'country' => 'required|string|max:255',
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $isFirstOutlet = $user->outlets()->count() === 0;
        $isDefault = $request->input('is_default', false) || $isFirstOutlet;

        // If setting as default, unset other defaults
        if ($isDefault) {
            $user->outlets()->update(['is_default' => false]);
        }

        $data = $validator->validated();
        $data['is_default'] = $isDefault;

        $outlet = $user->outlets()->create($data);

        return response()->json([
            'success' => true,
            'message' => 'Outlet created successfully',
            'data' => new OutletResource($outlet)
        ]);
    }

    /**
     * Update an outlet.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated', 'data' => []], 401);
        }

        $outlet = $user->outlets()->find($id);

        if (!$outlet) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'shop_name' => 'sometimes|required|string|max:255',
            'mobile' => 'sometimes|required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gst_number' => 'nullable|string|max:255',
            'address_line1' => 'sometimes|required|string|max:255',
            'address_line2' => 'nullable|string|max:255',
            'city' => 'sometimes|required|string|max:255',
            'state' => 'sometimes|required|string|max:255',
            'zipcode' => 'sometimes|required|string|max:20',
            'country' => 'sometimes|required|string|max:255',
            'latitude' => 'sometimes|required|string',
            'longitude' => 'sometimes|required|string',
            'is_default' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        if (isset($data['is_default']) && $data['is_default']) {
            $user->outlets()->where('id', '!=', $outlet->id)->update(['is_default' => false]);
        }

        $outlet->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Outlet updated successfully',
            'data' => new OutletResource($outlet)
        ]);
    }

    /**
     * Delete an outlet.
     */
    public function destroy($id): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated', 'data' => []], 401);
        }

        $outlet = $user->outlets()->find($id);

        if (!$outlet) {
            return response()->json([
                'success' => false,
                'message' => 'Outlet not found'
            ], 404);
        }

        // If deleting default, assign a new default if other outlets exist
        if ($outlet->is_default) {
            $otherOutlet = $user->outlets()->where('id', '!=', $outlet->id)->first();
            if ($otherOutlet) {
                $otherOutlet->update(['is_default' => true]);
            }
        }

        $outlet->delete();

        return response()->json([
            'success' => true,
            'message' => 'Outlet deleted successfully'
        ]);
    }
}
