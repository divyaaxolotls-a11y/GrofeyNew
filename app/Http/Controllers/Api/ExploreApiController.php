<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExploreResource;
use App\Models\Explore;
use App\Types\Api\ApiResponseType;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Explores')]
class ExploreApiController extends Controller
{
    /**
     * Get explore content. 
     * If 'status' is provided, filters by status. Otherwise, returns all.
     */
    #[QueryParameter('page', description: 'Page number for pagination.', type: 'int', default: 1, example: 1)]
    #[QueryParameter('per_page', description: 'Number of items per page', type: 'int', default: 15, example: 15)]
    #[QueryParameter('status', description: 'Optional status filter (e.g., public, non_public)', type: 'string', example: 'public')]
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->input('per_page', 15);
            $status = $request->input('status');
            $categoryId = $request->input('category_id'); 

            // $query = Explore::query();
            $query = Explore::with('category'); // Add 'with' here
            // Logic: IF $status has a value, apply the WHERE clause. 
            // ELSE, do nothing (return all).
            $query->when($status, function ($q) use ($status) {
                return $q->where('status', $status);
            });

            // Add this block to allow category filtering
                $query->when($categoryId, function ($q) use ($categoryId) {
                    return $q->where('category_id', $categoryId);
                });

            // Order by newest first
            $explores = $query->latest()->paginate($perPage);

            if ($explores->isEmpty()) {
                return ApiResponseType::sendJsonResponse(
                    success: true,
                    message: 'labels.no_explore_content_found',
                    data: [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                        'data' => []
                    ]
                );
            }

            // Transform data using the Resource
            $explores->getCollection()->transform(fn($item) => new ExploreResource($item));

            return ApiResponseType::sendJsonResponse(
                success: true,
                message: 'labels.explore_fetched_successfully',
                data: [
                    'current_page' => $explores->currentPage(),
                    'last_page' => $explores->lastPage(),
                    'per_page' => $explores->perPage(),
                    'total' => $explores->total(),
                    'data' => $explores->items(),
                ]
            );

        } catch (\Exception $e) {
            return ApiResponseType::sendJsonResponse(
                success: false,
                message: 'labels.error_fetching_explore',
                data: $e->getMessage()
            );
        }
    }
}