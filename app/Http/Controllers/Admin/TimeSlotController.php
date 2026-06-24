<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryTimeSlot;
use App\Models\Store;
use App\Types\Api\ApiResponseType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;

class TimeSlotController extends Controller
{
    public function index(): View
    {
        $page = 'time_slots';
        $page_title = "Delivery Time Slots";
        return view('admin.time_slots.index', compact('page', 'page_title'));
    }

    public function create(): View
    {
        $page = 'time_slots';
        $page_title = "Add Time Slot";
        $stores = Store::all(); // In case you want to assign to a store
        return view('admin.time_slots.form', compact('page', 'page_title', 'stores'));
    }

    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'title' => 'required|string|max:255',
    //         'start_time' => 'required',
    //         'end_time' => 'required',
    //         'is_active' => 'required|boolean',
    //     ]);

    //     DeliveryTimeSlot::create($request->all());
    //     return redirect()->route('admin.time-slots.index')->with('success', 'Time slot created successfully!');
    // }
    
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'is_active' => 'required',
        ]);
    
        // Ensure we only save the H:i format
       $data = $request->all();
$data['start_time'] = date('H:i:s', strtotime($request->start_time));
$data['end_time'] = date('H:i:s', strtotime($request->end_time));
$data['type'] = $request->type ?? 'normal';
$data['amount'] = $request->type === 'quick' ? ($request->amount ?? 0) : 0;

DeliveryTimeSlot::create($data);
        return redirect()->route('admin.time-slots.index')->with('success', 'Time slot created successfully!');
    }

    public function edit($id): View
    {
        $slot = DeliveryTimeSlot::findOrFail($id);
        $page = 'time_slots';
        $page_title = "Edit Time Slot";
        $stores = Store::all();
        return view('admin.time_slots.form', compact('slot', 'page', 'page_title', 'stores'));
    }

    // public function update(Request $request, $id)
    // {
    //     $slot = DeliveryTimeSlot::findOrFail($id);
    //     $request->validate([
    //         'title' => 'required|string|max:255',
    //         'start_time' => 'required',
    //         'end_time' => 'required',
    //         'is_active' => 'required|boolean',
    //     ]);

    //     $slot->update($request->all());
    //     return redirect()->route('admin.time-slots.index')->with('success', 'Time slot updated successfully!');
    // }
    
    public function update(Request $request, $id)
    {
        $slot = DeliveryTimeSlot::findOrFail($id);
        
        $request->validate([
            'title' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'is_active' => 'required',
        ]);
    
        $data = $request->all();
$data['start_time'] = date('H:i:s', strtotime($request->start_time));
$data['end_time'] = date('H:i:s', strtotime($request->end_time));
$data['type'] = $request->type ?? 'normal';
$data['amount'] = $request->type === 'quick' ? ($request->amount ?? 0) : 0;

$slot->update($data);
        return redirect()->route('admin.time-slots.index')->with('success', 'Time slot updated successfully!');
    }

    public function destroy($id): JsonResponse
    {
        DeliveryTimeSlot::findOrFail($id)->delete();
        return ApiResponseType::sendJsonResponse(true, 'Deleted successfully', []);
    }

    public function getTimeSlots(Request $request): JsonResponse
    {
        $query = DeliveryTimeSlot::with('store');
        $slots = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'draw' => intval($request->draw ?? 1),
            'recordsTotal' => DeliveryTimeSlot::count(),
            'data' => $slots->map(function ($row) {
                return [
                    'id' => $row->id,
                    'title' => $row->title ?? 'N/A',
                    'store' => $row->store->name ?? 'Global',
                    'time' => date('h:i A', strtotime($row->start_time)) . ' - ' . date('h:i A', strtotime($row->end_time)),
                    'max_orders' => $row->max_orders ?? 'No Limit',
                    'status' => $row->is_active ? '<span class="badge bg-green">Active</span>' : '<span class="badge bg-red">Inactive</span>',
                    'action' => '<a href="' . route('admin.time-slots.edit', $row->id) . '" class="btn btn-sm btn-primary">Edit</a>
                                 <button class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '">Delete</button>'
                ];
            }),
        ]);
    }
}