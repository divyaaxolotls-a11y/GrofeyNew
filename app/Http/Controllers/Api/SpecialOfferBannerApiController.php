<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpecialOfferBannerResource;
use App\Models\SpecialOfferBanner;
use App\Types\Api\ApiResponseType;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Special Offer Banners')]
class SpecialOfferBannerApiController extends Controller
{
    /**
     * Get all Special Offer Banners.
     */
    #[QueryParameter('page', description: 'Page number', type: 'int', default: 1)]
    #[QueryParameter('per_page', description: 'Items per page', type: 'int', default: 15)]
    #[QueryParameter('status', description: 'Filter by public or non_public', type: 'string')]
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = (int) $request->input('per_page', 15);
            $status = $request->input('status');

            $query = SpecialOfferBanner::query();

            // Filter by status if provided (public/non_public)
            $query->when($status, function ($q) use ($status) {
                return $q->where('status', $status);
            });

            // Order by newest first
            $banners = $query->latest()->paginate($perPage);

            if ($banners->isEmpty()) {
                return ApiResponseType::sendJsonResponse(
                    success: true,
                    message: 'labels.no_special_offer_banners_found',
                    data: [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => $perPage,
                        'total' => 0,
                        'data' => []
                    ]
                );
            }

            // Transform data using the Resource we created in Step 1
            $banners->getCollection()->transform(fn($item) => new SpecialOfferBannerResource($item));

            return ApiResponseType::sendJsonResponse(
                success: true,
                message: 'labels.special_offer_banners_fetched_successfully',
                data: [
                    'current_page' => $banners->currentPage(),
                    'last_page' => $banners->lastPage(),
                    'per_page' => $banners->perPage(),
                    'total' => $banners->total(),
                    'data' => $banners->items(),
                ]
            );

        } catch (\Exception $e) {
            return ApiResponseType::sendJsonResponse(
                success: false,
                message: 'labels.error_fetching_special_offer_banners',
                data: $e->getMessage()
            );
        }
    }
}