<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminPermissionEnum;
use App\Enums\DefaultSystemRolesEnum;
use App\Enums\SettingTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use App\Traits\ChecksPermissions;
use App\Types\Api\ApiResponseType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use AuthorizesRequests, ChecksPermissions;

    protected SettingService $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    protected function isDemoModeEnabled(): bool
    {
        try {
            $resource = $this->settingService->getSettingByVariable(SettingTypeEnum::SYSTEM());
            $settings = $resource ? ($resource->toArray(request())['value'] ?? []) : [];
            return (bool)($settings['demoMode'] ?? false);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index(): View
    {
        // Customer listing is controlled by explicit permission, not by the SystemUser policy
        if (!$this->hasPermission(AdminPermissionEnum::CUSTOMER_VIEW())) {
            abort(403, trans('labels.permission_denied'));
        }
        $columns = [
            ['data' => 'id', 'name' => 'id', 'title' => __('labels.id')],
            ['data' => 'name', 'name' => 'name', 'title' => __('labels.name')],
            ['data' => 'email', 'name' => 'email', 'title' => __('labels.email')],
            ['data' => 'wallet_balance', 'name' => 'wallet_balance', 'title' => 'Wallet Balance'],
            ['data' => 'mobile', 'name' => 'mobile', 'title' => __('labels.mobile')],
            ['data' => 'created_at', 'name' => 'created_at', 'title' => __('labels.created_at')],
            ['data' => 'actions', 'name' => 'actions', 'title' => 'Actions', 'orderable' => false, 'searchable' => false],
        ];

        return view('admin.customers.index', compact('columns'));
    }

    public function datatable(Request $request): JsonResponse
    {
        if (!$this->hasPermission(AdminPermissionEnum::CUSTOMER_VIEW())) {
            return ApiResponseType::sendJsonResponse(false, 'labels.permission_denied', [], 403);
        }

        $draw = $request->get('draw');
        $start = (int)$request->get('start', 0);
        $length = (int)$request->get('length', 10);
        $searchValue = $request->get('search')['value'] ?? '';

        $orderColumnIndex = $request->get('order')[0]['column'] ?? 0;
        $orderDirection = $request->get('order')[0]['dir'] ?? 'asc';

        // $columns = ['id', 'name', 'email', 'mobile', 'created_at'];
        $columns = ['id', 'name', 'email', 'wallet_balance', 'mobile', 'created_at'];

        $orderColumn = $columns[$orderColumnIndex] ?? 'id';

        // Customers: users that have role 'customer' and do not have admin/seller access panel
        // $query = User::query()
        //     ->where(function ($q) {
        //         $q->whereNull('access_panel')
        //             ->orWhere('access_panel', 'web');
        //     });
        
        $query = User::query()
        ->leftJoin('wallets', 'users.id', '=', 'wallets.user_id') // JOIN WALLETS
        ->select('users.*', 'wallets.balance as wallet_balance')
        ->where(function ($q) {
            $q->whereNull('users.access_panel')
                ->orWhere('users.access_panel', 'web');
        });

        $totalRecords = $query->count();

        if (!empty($searchValue)) {
            $query->where(function ($q) use ($searchValue) {
                $q->where('name', 'like', "%{$searchValue}%")
                    ->orWhere('email', 'like', "%{$searchValue}%");
            });
        }

        $filteredRecords = $query->count();

        $demo = $this->isDemoModeEnabled();
        // $data = $query
        //     ->orderBy($orderColumn, $orderDirection)
        //     ->skip($start)
        //     ->take($length)
        //     ->get()
        //     ->map(function ($user) use ($demo) {
        //         $email = $user->email ?? '';
        //         $mobile = $user->mobile ?? '';
        //         return [
        //             'id' => $user->id,
        //             'name' => $user->name,
        //             'email' => $demo ? Str::mask($email, '****', 3, 4) : $email,
        //             'mobile' => $demo ? Str::mask($mobile, '****', 3, 4) : $mobile,
        //             'created_at' => $user->created_at?->format('Y-m-d'),
        //         ];
        //     })
        //     ->toArray();
        
         $data = $query
        ->orderBy($orderColumn, $orderDirection)
        ->skip($start)->take($length)->get()
        ->map(function ($user) use ($demo) {
          
        $statusValue = strtolower((string) $user->getRawOriginal('status'));
        $statusBadge = $statusValue === 'active'
        ? '<span class="badge bg-success">Active</span>'
        : '<span class="badge bg-danger">Inactive</span>';

        
        if ($statusValue === 'active') {
            $statusBtn = '<button class="btn btn-sm btn-success toggle-status-btn"
                            data-id="' . $user->id . '"
                            data-status="active">
                            Active
                          </button>';
        } else {
            $statusBtn = '<button class="btn btn-sm btn-danger toggle-status-btn"
                            data-id="' . $user->id . '"
                            data-status="inactive">
                            Inactive
                          </button>';
        }
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $demo ? Str::mask($user->email, '****', 3, 4) : $user->email,
                'wallet_balance' => '<strong>'.number_format($user->wallet_balance ?? 0, 2).'</strong>',
                'status' => $statusBadge, // New Column Data
                'mobile' => $user->mobile,
                'created_at' => $user->created_at?->format('Y-m-d'),
                'actions' => '
                    <div class="btn-group">
                        <button class="btn btn-sm btn-primary add-wallet-btn" data-id="'.$user->id.'" data-name="'.$user->name.'">Manage Wallet</button>
                        '.$statusBtn.'
                    </div>'
            ];
        })->toArray();

        return response()->json([
            'draw' => intval($draw),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data,
        ]);
    }
    
    // 1. Logic for Add/Deduct Balance
    // public function manageWalletBalance(Request $request): JsonResponse
    // {
    //     $request->validate([
    //         'user_id' => 'required|exists:users,id',
    //         'amount' => 'required|numeric|min:1',
    //         'type' => 'required|in:add,deduct'
    //     ]);
    
    //     $userId = $request->user_id;
    //     $amount = $request->amount;
    
    //     if ($request->type === 'add') {
    //         // Add money
    //         \Illuminate\Support\Facades\DB::table('wallets')->updateOrInsert(
    //             ['user_id' => $userId],
    //             [
    //                 'balance' => \Illuminate\Support\Facades\DB::raw('balance + ' . $amount),
    //                 'currency_code' => 'USD',
    //                 'updated_at' => now(),
    //             ]
    //         );
    //     } else {
    //         // Deduct money
    //         $wallet = \Illuminate\Support\Facades\DB::table('wallets')->where('user_id', $userId)->first();
    //         if (!$wallet || $wallet->balance < $amount) {
    //             return response()->json(['success' => false, 'message' => 'Insufficient balance!'], 422);
    //         }
    //         \Illuminate\Support\Facades\DB::table('wallets')->where('user_id', $userId)->decrement('balance', $amount);
    //     }
    
    //     return response()->json(['success' => true, 'message' => 'Wallet updated!']);
    // }
    
    
    public function manageWalletBalance(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:1',
            'type' => 'required|in:add,deduct'
        ]);
    
        $userId = $request->user_id;
        $amount = $request->amount;
    
        try {
            \Illuminate\Support\Facades\DB::beginTransaction();
    
            // 1. Wallet balance update karein ya create karein
            \Illuminate\Support\Facades\DB::table('wallets')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'balance' => \Illuminate\Support\Facades\DB::raw($request->type === 'add' ? "balance + $amount" : "balance - $amount"),
                    'currency_code' => 'USD',
                    'updated_at' => now(),
                ]
            );
    
            // 2. Wallet ID nikalen (Transaction table mein entry ke liye)
            $wallet = \Illuminate\Support\Facades\DB::table('wallets')->where('user_id', $userId)->first();
    
            // 3. IMPORTANT: wallet_transactions table mein entry dalo taaki App mein dikhe
             \Illuminate\Support\Facades\DB::table('wallet_transactions')->insert([
                    'wallet_id'             => $wallet->id,
                    'user_id'               => $userId,
                    'amount'                => $amount,
                    'transaction_type'      => $request->type === 'add' ? 'deposit' : 'adjustment', // Table ENUM values: deposit, adjustment
                    'payment_method'        => 'admin_adjustment',
                    'currency_code'         => 'USD',
                    'status'                => 'completed', // Table ENUM values: pending, completed, etc.
                    'transaction_reference' => 'ADMIN_REF_' . time(),
                    'description'           => $request->type === 'add' ? 'Balance added by Admin' : 'Balance deducted by Admin',
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ]);
    
            \Illuminate\Support\Facades\DB::commit();
            return response()->json(['success' => true, 'message' => 'Wallet and History updated!']);
    
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    // 2. Logic for Active/Inactive
//   public function toggleCustomerStatus(Request $request): JsonResponse 
//     {
//         $user = User::findOrFail($request->user_id);
    
//         // If current is active, set to inactive. If currently inactive, set to active.
//         $user->status = ($user->status == 'active') ? 'inactive' : 'active';
//         $user->save();
    
//         return response()->json([
//             'success' => true, 
//             'message' => 'Customer is now ' . ucfirst($user->status)
//         ]);
//     }

   public function toggleCustomerStatus(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);
    
        // 1. Get the RAW string directly from the database (bypassing the Model's boolean cast)
        $userRecord = \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $request->user_id)
            ->first(['status']);
    
        if (!$userRecord) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }
    
        // 2. Determine the current status and the toggle
        $currentStatus = strtolower(trim((string)$userRecord->status));
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
    
        // 3. Update the database directly using DB::table
        // This ignores the 'boolean' cast in User.php and writes the string "inactive"
        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', $request->user_id)
            ->update(['status' => $newStatus]);
    
        // return response()->json([
        //     'success' => true,
        //     'message' => 'Customer is now ' . ucfirst($newStatus),
        //     'new_status' => $newStatus
        // ]);
            
            return response()->json(['success' => true]);

    }
        /**
     * Export customers as CSV
     */
    public function export(Request $request)
    {
        if (!$this->hasPermission(AdminPermissionEnum::CUSTOMER_EXPORT())) {
            return ApiResponseType::sendJsonResponse(false, 'labels.permission_denied', [], 403);
        }

        $filename = 'customers_' . now()->format('Y_m_d_H_i_s') . '.csv';

        $callback = function () {
            $handle = fopen('php://output', 'w');
            // CSV Header
            fputcsv($handle, ['ID', 'Name', 'Email', 'Mobile', 'Created At']);

            User::query()
                ->where(function ($q) {
                    $q->whereNull('access_panel')
                        ->orWhere('access_panel', 'web');
                })
                ->orderBy('id', 'desc')
                ->chunk(500, function ($users) use ($handle) {
                    foreach ($users as $user) {
                        fputcsv($handle, [
                            $user->id,
                            $user->name,
                            $user->email,
                            $user->mobile,
                            optional($user->created_at)->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($handle);
        };

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
