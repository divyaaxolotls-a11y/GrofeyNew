<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TargetGift;
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class TargetGiftController extends Controller
{
    public function index(): View
    {
        $page_title = "Target Gifts";
        return view('admin.target_gifts.index', compact('page_title'));
    }
    
//     public function getUserTargetGift(Request $request): JsonResponse
// {
//     $userId = $request->user()->id; // or pass user_id as needed

//     // Sum all completed orders for this user
//     $totalSpent = \App\Models\Order::where('user_id', $userId)
//                     ->where('payment_status', 'paid') // adjust status as per your flow
//                     ->sum('final_total');

//     // Find the highest gift the user qualifies for
//     $eligibleGift = TargetGift::where('status', 'active')
//                     ->where('target_amount', '<=', $totalSpent)
//                     ->orderBy('target_amount', 'desc')
//                     ->first();

//     // Find the next gift (not yet achieved)
//     $nextGift = TargetGift::where('status', 'active')
//                     ->where('target_amount', '>', $totalSpent)
//                     ->orderBy('target_amount', 'asc')
//                     ->first();

//     return response()->json([
//         'success'       => true,
//         'total_spent'   => $totalSpent,
//         'eligible_gift' => $eligibleGift ? [
//             'gift_name'     => $eligibleGift->gift_name,
//             'target_amount' => $eligibleGift->target_amount,
//             'gift_image'    => $eligibleGift->gift_image 
//                                 ? asset('storage/' . $eligibleGift->gift_image) 
//                                 : null,
//         ] : null,
//         'next_gift' => $nextGift ? [
//             'gift_name'      => $nextGift->gift_name,
//             'target_amount'  => $nextGift->target_amount,
//             'amount_needed'  => $nextGift->target_amount - $totalSpent,
//             'gift_image'     => $nextGift->gift_image 
//                                 ? asset('storage/' . $nextGift->gift_image) 
//                                 : null,
//         ] : null,
//     ]);
// }

    public function getUserTargetGift(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
    
        // 1. Sirf un items ka total sum nikalen jo excluded categories mein NAHI hain
        // Hum sirf 'paid' orders ke items uthayenge
        $totalSpent = \App\Models\OrderItem::whereHas('order', function ($query) use ($userId) {
                $query->where('user_id', $userId)
                      ->where('payment_status', 'paid') // Adjust logic as per your payment status
                      ->whereNotIn('status', ['cancelled', 'rejected', 'failed']);
            })
            ->whereHas('product.category', function ($query) {
                $query->where('exclude_from_rewards', 0); // Sirf eligible categories
            })
            ->sum('subtotal'); // Items ka subtotal (taxes included as per your system)
    
        // 2. Find the highest gift the user qualifies for based on FILTERED amount
        $eligibleGift = TargetGift::where('status', 'active')
                        ->where('target_amount', '<=', $totalSpent)
                        ->orderBy('target_amount', 'desc')
                        ->first();
    
        // 3. Find the next gift
        $nextGift = TargetGift::where('status', 'active')
                        ->where('target_amount', '>', $totalSpent)
                        ->orderBy('target_amount', 'asc')
                        ->first();
    
        return response()->json([
            'success'       => true,
            'eligible_spent'=> (float)$totalSpent, // Yeh filtered amount hai
            'eligible_gift' => $eligibleGift ? [
                'gift_name'     => $eligibleGift->gift_name,
                'target_amount' => $eligibleGift->target_amount,
                'gift_image'    => $eligibleGift->gift_image 
                                    ? asset('storage/' . $eligibleGift->gift_image) 
                                    : null,
            ] : null,
            'next_gift' => $nextGift ? [
                'gift_name'      => $nextGift->gift_name,
                'target_amount'  => $nextGift->target_amount,
                'amount_needed'  => round($nextGift->target_amount - $totalSpent, 2),
                'gift_image'     => $nextGift->gift_image 
                                    ? asset('storage/' . $nextGift->gift_image) 
                                    : null,
            ] : null,
        ]);
    }

    public function create(): View
    {
        $page_title = "Add Target Gift";
        return view('admin.target_gifts.form', compact('page_title'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'target_amount' => 'required|numeric|min:1',
            'gift_name'     => 'required|string|max:255',
            'gift_image'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status'        => 'required|in:active,inactive',
        ]);

        $data = $request->except('gift_image');

        if ($request->hasFile('gift_image')) {
            $data['gift_image'] = $request->file('gift_image')
                                    ->store('target_gifts', 'public');
        }

        TargetGift::create($data);

        return redirect()->route('admin.target-gifts.index')
                         ->with('success', 'Target Gift added successfully!');
    }

    public function edit($id): View
    {
        $gift = TargetGift::findOrFail($id);
        $page_title = "Edit Target Gift";
        return view('admin.target_gifts.form', compact('gift', 'page_title'));
    }

    public function update(Request $request, $id)
    {
        $gift = TargetGift::findOrFail($id);

        $request->validate([
            'target_amount' => 'required|numeric|min:1',
            'gift_name'     => 'required|string|max:255',
            'gift_image'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status'        => 'required|in:active,inactive',
        ]);

        $data = $request->except('gift_image');

        if ($request->hasFile('gift_image')) {
            // Delete old image
            if ($gift->gift_image) {
                Storage::disk('public')->delete($gift->gift_image);
            }
            $data['gift_image'] = $request->file('gift_image')
                                    ->store('target_gifts', 'public');
        }

        $gift->update($data);

        return redirect()->route('admin.target-gifts.index')
                         ->with('success', 'Target Gift updated!');
    }

    public function destroy($id): JsonResponse
    {
        $gift = TargetGift::findOrFail($id);

        // Delete image from storage
        if ($gift->gift_image) {
            Storage::disk('public')->delete($gift->gift_image);
        }

        $gift->delete();

        return ApiResponseType::sendJsonResponse(true, 'Deleted successfully', []);
    }

    public function getGifts(Request $request): JsonResponse
    {
        $gifts = TargetGift::orderBy('target_amount', 'asc')->get();

        return response()->json([
            'draw'         => intval($request->draw),
            'recordsTotal' => TargetGift::count(),
            'data'         => $gifts->map(function ($row) {
                return [
                    'id'            => $row->id,
                    'target_amount' => '₹' . number_format($row->target_amount, 2),
                    'gift_name'     => $row->gift_name,
                    'gift_image'    => $row->gift_image
                        ? '<img src="' . asset('storage/' . $row->gift_image) . '" height="50" style="border-radius:6px;">'
                        : '<span class="text-muted">No image</span>',
                    'status' => '<span class="badge bg-' . ($row->status == 'active' ? 'green' : 'red') . '-lt">' . $row->status . '</span>',
                    'action' => '<a href="' . route('admin.target-gifts.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                 <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                ];
            }),
        ]);
    }
}