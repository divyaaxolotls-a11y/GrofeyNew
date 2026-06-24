<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\PincodeDeliveryCharge;
use Illuminate\Http\Request;

class PincodeDeliveryController extends Controller
{
    public function index()
    {
        $records = PincodeDeliveryCharge::latest()->paginate(20);
        return view('admin.pincode-delivery.index', compact('records'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pincode'       => 'required|string|max:10',
            'city'          => 'nullable|string|max:100',
            'normal_charge' => 'required|numeric|min:0',
            'quick_charge'  => 'required|numeric|min:0',
            'price'         => 'required|numeric|min:0',  // NEW
        ]);

        PincodeDeliveryCharge::create($request->only([
            'pincode', 'city', 'normal_charge', 'quick_charge', 'price'  // NEW
        ]));

        return redirect()->route('admin.pincode-delivery.index')
            ->with('success', 'Pincode added successfully!');
    }

    public function edit($id)
    {
        $records    = PincodeDeliveryCharge::latest()->paginate(20);
        $editRecord = PincodeDeliveryCharge::findOrFail($id);
        return view('admin.pincode-delivery.index', compact('records', 'editRecord'));
    }

public function update(Request $request, $id)
{
    $record = PincodeDeliveryCharge::findOrFail($id);

    $request->validate([
        'pincode'       => 'required|string|max:10',
        'city'          => 'nullable|string|max:100',
        'normal_charge' => 'required|numeric|min:0',
        'quick_charge'  => 'required|numeric|min:0',
        'price'         => 'required|numeric|min:0',
    ]);

    $record->update($request->only([
        'pincode', 'city', 'normal_charge', 'quick_charge', 'price'
    ]));

    return redirect()->route('admin.pincode-delivery.index')
        ->with('success', 'Pincode updated successfully!');
}

    public function destroy($id)
    {
        PincodeDeliveryCharge::findOrFail($id)->delete();
        return redirect()->route('admin.pincode-delivery.index')
            ->with('success', 'Pincode deleted!');
    }

    public function datatable(Request $request)
    {
        $records = PincodeDeliveryCharge::latest()->get();
        return response()->json([
            'data' => $records->map(fn($r) => [
                'id'            => $r->id,
                'pincode'       => $r->pincode,
                'city'          => $r->city ?? '-',
                'normal_charge' => '₹ ' . number_format($r->normal_charge, 2),
                'quick_charge'  => '₹ ' . number_format($r->quick_charge, 2),
                'price'         => '₹ ' . number_format($r->price, 2),  // NEW
            ])
        ]);
    }
}