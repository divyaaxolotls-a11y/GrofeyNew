<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PincodeDeliveryCharge;
use App\Http\Resources\PincodeDeliveryResource;
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PincodeApiController extends Controller
{
    
    
     public function getAllPincodes(): JsonResponse
    {
        // Saare pincodes fetch karein
        $data = PincodeDeliveryCharge::orderBy('pincode', 'asc')->get();

        return ApiResponseType::sendJsonResponse(
            true,
            'All pincodes fetched successfully',
            PincodeDeliveryResource::collection($data)
        );
    }
    /**
     * Get delivery charges based on pincode
     */
    public function getPincodeDetails(Request $request): JsonResponse
    {
        $request->validate([
            'pincode' => 'required|string'
        ]);

        $pincode = $request->pincode;

        // DB mein pincode dhoondein
        $data = PincodeDeliveryCharge::where('pincode', $pincode)->first();

        if (!$data) {
            return ApiResponseType::sendJsonResponse(
                false,
                'Delivery not available for this pincode',
                []
            );
        }

        return ApiResponseType::sendJsonResponse(
            true,
            'Pincode details fetched successfully',
            new PincodeDeliveryResource($data)
        );
    }
}