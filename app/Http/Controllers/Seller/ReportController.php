<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SellerOrder;
use App\Models\SellerOrderItem;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\PromoUsage;
use App\Services\CurrencyService;
use App\Traits\PanelAware;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    use PanelAware;

    protected CurrencyService $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    // ─────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────

    protected function getSeller()
    {
        return auth()->user()?->seller();
    }
    
        // ═══════════════════════════════════════════════════════════
    // GST / INVOICE REPORT
    // ═══════════════════════════════════════════════════════════

    public function gstReport(): View
    {
        return view('seller.reports.gst');
    }

      public function gstData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('seller_order_items as soi')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->join('order_items as oi', 'oi.id', '=', 'soi.order_item_id')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('products as p', 'p.id', '=', 'soi.product_id')
            ->join('product_variants as pv', 'pv.id', '=', 'oi.product_variant_id')
            ->leftJoin('product_taxes as pt', 'pt.product_id', '=', 'p.id')
            ->leftJoin('tax_class_tax_rate as tctr', 'tctr.tax_class_id', '=', 'pt.tax_class_id')
            ->leftJoin('tax_rates as tr', 'tr.id', '=', 'tctr.tax_rate_id')
            ->where('so.seller_id', $seller->id)
            ->where('oi.status', 'delivered')
            ->whereBetween('soi.created_at', [$start, $end])
            ->select(
                'o.id as order_id',
                'so.created_at as invoice_date',
                'u.name as customer',
                'u.email',
                'p.title as product',
                'p.hsn_code',
                               'oi.sku',
                'oi.quantity',
                'oi.price',
                'oi.subtotal',
                DB::raw('COALESCE(oi.tax_percent, 0) as tax_percent'),
                DB::raw('(COALESCE(oi.tax_amount, 0) * oi.quantity) as tax_amount'),
                DB::raw('ROUND(oi.subtotal - (COALESCE(oi.tax_amount, 0) * oi.quantity), 2) as taxable_amount')
            )
            ->orderByDesc('so.created_at')


            ->get();

        // HSN-wise summary
        $hsnSummary = $rows->groupBy('hsn_code')->map(fn($g, $hsn) => [
            'hsn_code'      => $hsn ?: 'N/A',
            'total_qty'     => $g->sum('quantity'),
            'taxable_value' => $g->sum('taxable_amount'),
            'tax_collected' => $g->sum('tax_amount'),
            'total_value'   => $g->sum('subtotal'),
        ])->values();

        // Tax rate wise summary
        $taxRateSummary = $rows->groupBy('tax_percent')->map(fn($g, $rate) => [
            'tax_rate'      => $rate . '%',
            'taxable_value' => $g->sum('taxable_amount'),
            'tax_collected' => $g->sum('tax_amount'),
            'invoice_count' => $g->count(),
        ])->values();

        $summary = [
            'total_invoices'   => $rows->count(),
            'total_revenue'    => $rows->sum('subtotal'),
            'total_taxable'    => $rows->sum('taxable_amount'),
            'total_tax'        => $rows->sum('tax_amount'),
            'total_cgst'       => round($rows->sum('tax_amount') / 2, 2),
            'total_sgst'       => round($rows->sum('tax_amount') / 2, 2),
        ];

        return response()->json(compact('summary', 'rows', 'hsnSummary', 'taxRateSummary'));
    }



    // protected function dateRange(Request $request): array
    // {
    //     $range = $request->get('range', '30');
    //     $from  = $request->get('from');
    //     $to    = $request->get('to');

    //     if ($from && $to) {
    //         return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
    //     }

    //     $end   = Carbon::now()->endOfDay();
    //     $start = match ((string) $range) {
    //         '7'   => Carbon::now()->subDays(7)->startOfDay(),
    //         '90'  => Carbon::now()->subDays(90)->startOfDay(),
    //         '365' => Carbon::now()->subDays(365)->startOfDay(),
    //         default => Carbon::now()->subDays(30)->startOfDay(),
    //     };

    //     return [$start, $end];
    // }
    
    protected function dateRange(Request $request): array
    {
        $range = $request->get('range', '30'); // Default 30 days
        $from  = $request->get('from');
        $to    = $request->get('to');
    
        if ($from && $to) {
            return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
        }
    
        $end   = Carbon::now()->endOfDay();
        $start = match ((string) $range) {
            '1'   => Carbon::now()->startOfDay(),       // TODAY logic added
            '7'   => Carbon::now()->subDays(7)->startOfDay(),
            '90'  => Carbon::now()->subDays(90)->startOfDay(),
            '365' => Carbon::now()->subDays(365)->startOfDay(),
            default => Carbon::now()->subDays(30)->startOfDay(),
        };
    
        return [$start, $end];
    }

    // ─────────────────────────────────────────────
    // 1. ORDER REPORT
    // ─────────────────────────────────────────────

    public function orderReport(): View
    {
        return view('seller.reports.order');
    }

    public function orderReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $status       = $request->get('status');
        $paymentType  = $request->get('payment_type');

        $query = SellerOrderItem::with(['sellerOrder.order', 'orderItem', 'product'])
            ->whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->whereBetween('created_at', [$start, $end]);

        if ($status) {
            $query->whereHas('orderItem', fn($q) => $q->where('status', $status));
        }

        if ($paymentType) {
            $query->whereHas('sellerOrder.order', fn($q) => $q->where('payment_method', $paymentType));
        }

        $items = $query->get();

        // Summary
        $summary = [
            'total'      => $items->count(),
            'delivered'  => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')->count(),
            'pending'    => $items->filter(fn($i) => $i->orderItem?->status === 'pending')->count(),
            'processing' => $items->filter(fn($i) => $i->orderItem?->status === 'processing')->count(),
            'cancelled'  => $items->filter(fn($i) => $i->orderItem?->status === 'cancelled')->count(),
            'returned'   => $items->filter(fn($i) => $i->orderItem?->status === 'returned')->count(),
            'revenue'    => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')
                                  ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
            'delivery_charges' => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')
                                        ->sum(fn($i) => $i->sellerOrder?->order?->delivery_charge ?? 0),
        ];

        // Daily trend (group by date)
        $trend = $items->groupBy(fn($i) => $i->created_at->format('Y-m-d'))
            ->map(fn($group, $date) => [
                'date'      => $date,
                'total'     => $group->count(),
                'delivered' => $group->filter(fn($i) => $i->orderItem?->status === 'delivered')->count(),
                'pending'   => $group->filter(fn($i) => $i->orderItem?->status === 'pending')->count(),
            ])
            ->values();

        // Status breakdown
        $statusBreakdown = $items->groupBy(fn($i) => $i->orderItem?->status ?? 'unknown')
            ->map(fn($g, $s) => ['status' => $s, 'count' => $g->count()])
            ->values();

        // Payment method breakdown
        $paymentBreakdown = $items->groupBy(fn($i) => $i->sellerOrder?->order?->payment_method ?? 'unknown')
            ->map(fn($g, $m) => ['method' => $m, 'count' => $g->count()])
            ->values();

        // Recent orders table
        $rows = $query->latest()->take(50)->get()->map(fn($i) => [
            'order_id'    => $i->sellerOrder?->order_id,
            'customer'    => $i->sellerOrder?->order?->shipping_name,
            'product'     => $i->product?->title,
            'qty'         => $i->orderItem?->quantity,
            'subtotal'    => $i->orderItem?->subtotal,
            'payment'     => $i->sellerOrder?->order?->payment_method,
            'status'      => $i->orderItem?->status,
            'date'        => $i->created_at->format('Y-m-d H:i'),
        ]);

        return response()->json(compact('summary', 'trend', 'statusBreakdown', 'paymentBreakdown', 'rows'));
    }

    // ─────────────────────────────────────────────
    // 2. CUSTOMER REPORT
    // ─────────────────────────────────────────────

    public function customerReport(): View
    {
        return view('seller.reports.customer');
    }

    public function customerReportData_old(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // All customers who ordered from this seller in date range
        $customerData = SellerOrder::where('seller_id', $seller->id)
            ->whereBetween('created_at', [$start, $end])
            ->with('order.user')
            ->get()
            ->groupBy(fn($so) => $so->order?->user_id)
            ->map(function ($orders, $userId) {
                $user       = $orders->first()?->order?->user;
                $totalSpent = $orders->sum('total_price');
                $orderCount = $orders->count();
                $lastOrder  = $orders->max('created_at');
                return [
                    'user_id'     => $userId,
                    'name'        => $user?->name ?? 'Guest',
                    'email'       => $user?->email ?? '-',
                    'phone'       => $user?->phone ?? '-',
                    'order_count' => $orderCount,
                    'total_spent' => $totalSpent,
                    'last_order'  => $lastOrder ? Carbon::parse($lastOrder)->format('Y-m-d') : '-',
                    'type'        => $orderCount >= 3 ? 'repeat' : 'new',
                ];
            })
            ->values();

        $summary = [
            'total'        => $customerData->count(),
            'new'          => $customerData->where('type', 'new')->count(),
            'repeat'       => $customerData->where('type', 'repeat')->count(),
            'top_spender'  => $customerData->sortByDesc('total_spent')->first()['name'] ?? '-',
            'avg_order_val' => $customerData->count()
                ? round($customerData->sum('total_spent') / $customerData->sum('order_count'), 2)
                : 0,
        ];

        $topCustomers   = $customerData->sortByDesc('total_spent')->take(10)->values();
        $repeatCustomers = $customerData->where('type', 'repeat')->sortByDesc('order_count')->take(10)->values();

        return response()->json(compact('summary', 'topCustomers', 'repeatCustomers', 'customerData'));
    }
    
    
        public function customerReportData(Request $request): \Illuminate\Http\JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // Fetch all active target gifts
        $gifts = \App\Models\TargetGift::where('status', 'active')
            ->orderBy('target_amount', 'asc')
            ->get();

        // All customers who ordered from this seller in date range
        $customerData = \App\Models\SellerOrder::where('seller_id', $seller->id)
            ->whereBetween('created_at', [$start, $end])
            ->with(['order.user', 'items.orderItem']) // Load items to check delivery status
            ->get()
            ->groupBy(fn($so) => $so->order?->user_id)
            ->map(function ($orders, $userId) use ($gifts) {
                $user       = $orders->first()?->order?->user;
                $orderCount = $orders->count();
                $lastOrder  = $orders->max('created_at');

                // 👉 ONLY calculate total spent based on DELIVERED items
                $totalSpent = 0;
                foreach ($orders as $order) {
                    if ($order->items) {
                        foreach ($order->items as $sellerItem) {
                            if ($sellerItem->orderItem && $sellerItem->orderItem->status === 'delivered') {
                                $totalSpent += $sellerItem->orderItem->subtotal;
                            }
                        }
                    }
                }

                // Calculate target gift progress based on DELIVERED spent
                $achievedGifts = [];
                $nextGift = null;
                $progressPercent = 0;
                $amountNeeded = 0;

                foreach ($gifts as $gift) {
                    if ($totalSpent >= $gift->target_amount) {
                        $achievedGifts[] = [
                            'id' => $gift->id,
                            'gift_name' => $gift->gift_name,
                            'target_amount' => (float)$gift->target_amount
                        ];
                    } else {
                        if ($nextGift === null) {
                            $nextGift = [
                                'id' => $gift->id,
                                'gift_name' => $gift->gift_name,
                                'target_amount' => (float)$gift->target_amount
                            ];
                            $amountNeeded = $gift->target_amount - $totalSpent;
                            $progressPercent = min(100, round(($totalSpent / $gift->target_amount) * 100));
                        }
                    }
                }

                if ($nextGift === null && $gifts->isNotEmpty()) {
                    $progressPercent = 100;
                    $amountNeeded = 0;
                }

                return [
                    'user_id'          => $userId,
                    'name'             => $user?->name ?? 'Guest',
                    'email'            => $user?->email ?? '-',
                    'phone'            => $user?->phone ?? '-',
                    'order_count'      => $orderCount,
                    'total_spent'      => $totalSpent, // This is now DELIVERED spent
                    'last_order'       => $lastOrder ? \Carbon\Carbon::parse($lastOrder)->format('Y-m-d') : '-',
                    'type'             => $orderCount >= 3 ? 'repeat' : 'new',
                    'achieved_gifts'   => $achievedGifts,
                    'next_gift'        => $nextGift,
                    'progress_percent' => $progressPercent,
                    'amount_needed'    => $amountNeeded,
                ];
            })
            ->values();

        $summary = [
            'total'        => $customerData->count(),
            'new'          => $customerData->where('type', 'new')->count(),
            'repeat'       => $customerData->where('type', 'repeat')->count(),
            'top_spender'  => $customerData->sortByDesc('total_spent')->first()['name'] ?? '-',
            'avg_order_val' => $customerData->count()
                ? round($customerData->sum('total_spent') / $customerData->sum('order_count'), 2)
                : 0,
        ];

        $topCustomers   = $customerData->sortByDesc('total_spent')->take(10)->values();
        $repeatCustomers = $customerData->where('type', 'repeat')->sortByDesc('order_count')->take(10)->values();

        // This passes the calculated gifts to the frontend
        return response()->json(compact('summary', 'topCustomers', 'repeatCustomers', 'customerData', 'gifts'));
    }


    // ─────────────────────────────────────────────
    // 3. PRODUCT DEMAND REPORT
    // ─────────────────────────────────────────────

    public function productDemandReport(): View
    {
        return view('seller.reports.product-demand');
    }

    public function productDemandData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $items = SellerOrderItem::with(['product', 'orderItem'])
            ->whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->whereBetween('created_at', [$start, $end])
            ->whereHas('orderItem', fn($q) => $q->where('status', 'delivered'))
            ->get();

        $productData = $items->groupBy('product_id')
            ->map(function ($group) {
                $product  = $group->first()?->product;
                $qtySold  = $group->sum(fn($i) => $i->orderItem?->quantity ?? 0);
                $revenue  = $group->sum(fn($i) => $i->orderItem?->subtotal ?? 0);
                return [
                    'product_id' => $product?->id,
                    'name'       => $product?->title ?? 'Unknown',
                    'qty_sold'   => $qtySold,
                    'revenue'    => $revenue,
                    'orders'     => $group->count(),
                ];
            })
            ->sortByDesc('qty_sold')
            ->values();

        $highDemand = $productData->take(10)->values();
        $lowDemand  = $productData->sortBy('qty_sold')->take(10)->values();

        $summary = [
            'total_products' => $productData->count(),
            'total_qty_sold' => $productData->sum('qty_sold'),
            'total_revenue'  => $productData->sum('revenue'),
            'top_product'    => $productData->first()['name'] ?? '-',
        ];

        return response()->json(compact('summary', 'highDemand', 'lowDemand', 'productData'));
    }

    // ─────────────────────────────────────────────
    // 4. UNSOLD PRODUCTS REPORT
    // ─────────────────────────────────────────────

    public function unsoldProductsReport(): View
    {
        return view('seller.reports.unsold-products');
    }

    public function unsoldProductsData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $days   = (int) $request->get('days', 30);
        $cutoff = Carbon::now()->subDays($days);

        // Products sold in the cutoff period
        $soldProductIds = SellerOrderItem::whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->where('created_at', '>=', $cutoff)
            ->pluck('product_id')
            ->unique();

        // All seller products not in sold list
        $unsoldProducts = Product::where('seller_id', $seller->id)
            ->whereNotIn('id', $soldProductIds)
            ->select('id', 'title', 'created_at', 'status', 'seller_id')
            ->get()
            ->map(function ($p) {
                $lastSale = SellerOrderItem::where('product_id', $p->id)
                    ->latest()
                    ->value('created_at');
                return [
                    'id'         => $p->id,
                    'name'       => $p->title,
                    'status'     => $p->status,
                    'created_at' => $p->created_at->format('Y-m-d'),
                    'last_sold'  => $lastSale ? Carbon::parse($lastSale)->format('Y-m-d') : 'Never',
                    'days_unsold'=> $lastSale ? Carbon::parse($lastSale)->diffInDays(now()) : 'N/A',
                ];
            });

        $summary = [
            'total_products' => $unsoldProducts->count(),
            'never_sold'     => $unsoldProducts->where('last_sold', 'Never')->count(),
            'cutoff_days'    => $days,
        ];

        return response()->json(compact('summary', 'unsoldProducts'));
    }

    // ─────────────────────────────────────────────
    // 5. WALLET & CASHBACK REPORT
    // ─────────────────────────────────────────────

    public function walletReport(): View
    {
        return view('seller.reports.wallet');
    }

    public function walletReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // Seller wallet transactions via user_id
        $userId = auth()->id();
        $transactions = DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->get();

        $credits = $transactions->whereIn('transaction_type', ['deposit', 'refund'])->sum('amount');
        $debits  = $transactions->whereIn('transaction_type', ['payment', 'adjustment'])->sum('amount');
        $balance = $credits - $debits;

        $trend = $transactions->groupBy(fn($t) => Carbon::parse($t->created_at)->format('Y-m-d'))
            ->map(fn($g, $date) => [
                'date'    => $date,
                'credits' => $g->whereIn('transaction_type', ['deposit', 'refund'])->sum('amount'),
                'debits'  => $g->whereIn('transaction_type', ['payment', 'adjustment'])->sum('amount'),
            ])->values();

        $summary = [
            'total_credits'  => $credits,
            'total_debits'   => $debits,
            'net_balance'    => $balance,
            'transactions'   => $transactions->count(),
        ];

        $rows = $transactions->take(50)->map(fn($t) => [
            'date'        => Carbon::parse($t->created_at)->format('Y-m-d H:i'),
            'type'        => in_array($t->transaction_type, ['deposit', 'refund']) ? 'credit' : 'debit',
            'amount'      => $t->amount,
            'description' => $t->description ?? '-',
            'reference'   => $t->transaction_reference ?? '-',
        ])->values();

        return response()->json(compact('summary', 'trend', 'rows'));
    }

    // ─────────────────────────────────────────────
    // 6. STOCK REPORT
    // ─────────────────────────────────────────────

    public function stockReport(): View
    {
        return view('seller.reports.stock');
    }

    // public function stockReportData(Request $request): JsonResponse
    // {
    //     $seller        = $this->getSeller();
    //     $lowStockThreshold = (int) $request->get('threshold', 10);
    //     $filter        = $request->get('filter', 'all'); // all | low | out

    //     $query = ProductVariant::whereHas('product', fn($q) => $q->where('seller_id', $seller->id))
    //         ->with(['product:id,title,seller_id']);

    //     if ($filter === 'low') {
    //         $query->where('stock', '>', 0)->where('stock', '<=', $lowStockThreshold);
    //     } elseif ($filter === 'out') {
    //         $query->where('stock', 0);
    //     }

    //     // $variants = $query->get()->map(fn($v) => [
    //     //     'product_id'   => $v->product_id,
    //     //     'product_name' => $v->product?->title,
    //     //     'variant'      => $v->title ?? 'Default',
    //     //     'sku'          => $v->sku,
    //     //     'stock'        => $v->stock,
    //     //     'status'       => $v->stock === 0 ? 'out_of_stock' : ($v->stock <= $lowStockThreshold ? 'low_stock' : 'in_stock'),
    //     // ]);
        
    //     $variants = $query->get()->map(fn($v) => [
    //         'id'           => $v->id, // Add this: The StoreProductVariant ID
    //         'product_id'   => $v->product_id,
    //         'product_name' => $v->product?->title,
    //         'variant'      => $v->title ?? 'Default',
    //         'sku'          => $v->sku,
    //         'stock'        => $v->stock,
    //         'status'       => $v->stock === 0 ? 'out_of_stock' : ($v->stock <= $lowStockThreshold ? 'low_stock' : 'in_stock'),
    //     ]);

    //     $summary = [
    //         'total_variants' => $variants->count(),
    //         'in_stock'       => $variants->where('status', 'in_stock')->count(),
    //         'low_stock'      => $variants->where('status', 'low_stock')->count(),
    //         'out_of_stock'   => $variants->where('status', 'out_of_stock')->count(),
    //     ];

    //     return response()->json(compact('summary', 'variants'));
    // }

    public function stockReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $storeId = $seller->stores->first()->id ?? 0; // Get the seller's store ID
        
        $lowStockThreshold = (int) $request->get('threshold', 10);
        $filter = $request->get('filter', 'all');
    
        // FIX: Query StoreProductVariant instead of ProductVariant
        $query = \App\Models\StoreProductVariant::where('store_id', $storeId)
            ->with(['productVariant.product']);
    
        if ($filter === 'low') {
            $query->where('stock', '>', 0)->where('stock', '<=', $lowStockThreshold);
        } elseif ($filter === 'out') {
            $query->where('stock', 0);
        }
    
        $variants = $query->get()->map(fn($v) => [
            'id'           => $v->id, // This is now the correct StoreProductVariant ID
            'product_name' => $v->productVariant->product->title ?? 'N/A',
            'variant'      => $v->productVariant->title ?? 'Default',
            'sku'          => $v->sku ?? $v->productVariant->sku,
            'stock'        => (int) $v->stock,
            'status'       => $v->stock == 0 ? 'out_of_stock' : ($v->stock <= $lowStockThreshold ? 'low_stock' : 'in_stock'),
        ]);
    
        $summary = [
            'total_variants' => $variants->count(),
            'in_stock'       => $variants->where('status', 'in_stock')->count(),
            'low_stock'      => $variants->where('status', 'low_stock')->count(),
            'out_of_stock'   => $variants->where('status', 'out_of_stock')->count(),
        ];
    
        return response()->json(compact('summary', 'variants'));
    }
    // ─────────────────────────────────────────────
    // 7. INACTIVE CUSTOMERS REPORT
    // ─────────────────────────────────────────────

    public function inactiveCustomersReport(): View
    {
        return view('seller.reports.inactive-customers');
    }

    public function inactiveCustomersData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $days   = (int) $request->get('days', 60);
        $cutoff = Carbon::now()->subDays($days);

        // Customers who ordered from this seller but NOT recently
        $allCustomerOrders = SellerOrder::where('seller_id', $seller->id)
            ->with('order.user')
            ->get()
            ->groupBy(fn($so) => $so->order?->user_id);

        $inactive = $allCustomerOrders->filter(function ($orders) use ($cutoff) {
            $lastOrder = $orders->max('created_at');
            return $lastOrder && Carbon::parse($lastOrder)->lt($cutoff);
        })->map(function ($orders) use ($days) {
            $user      = $orders->first()?->order?->user;
            $lastOrder = $orders->max('created_at');
            return [
                'name'          => $user?->name ?? 'Guest',
                'email'         => $user?->email ?? '-',
                'phone'         => $user?->phone ?? '-',
                'total_orders'  => $orders->count(),
                'total_spent'   => $orders->sum('total_price'),
                'last_order'    => Carbon::parse($lastOrder)->format('Y-m-d'),
                'days_inactive' => Carbon::parse($lastOrder)->diffInDays(now()),
            ];
        })->sortByDesc('days_inactive')->values();

        $summary = [
            'total_inactive' => $inactive->count(),
            'avg_days'       => $inactive->count() ? round($inactive->avg('days_inactive')) : 0,
            'total_lost_revenue' => $inactive->sum('total_spent'),
            'threshold_days' => $days,
        ];

        return response()->json(compact('summary', 'inactive'));
    }

    // ─────────────────────────────────────────────
    // 8. COUPONS / PROMO REPORT
    // ─────────────────────────────────────────────

    public function couponReport(): View
    {
        return view('seller.reports.coupon');
    }

    public function couponReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // Promo usages linked to this seller's orders
        $usages = DB::table('order_promo_line')
            ->join('promo', 'promo.id', '=', 'order_promo_line.promo_id')
            ->join('orders', 'orders.id', '=', 'order_promo_line.order_id')
            ->join('seller_orders', 'seller_orders.order_id', '=', 'orders.id')
            ->where('seller_orders.seller_id', $seller->id)
            ->whereBetween('order_promo_line.created_at', [$start, $end])
            ->whereNull('order_promo_line.deleted_at')
            ->select(
                'promo.code',
                'promo.discount_type',
                'promo.discount_amount as discount_value',
                DB::raw('COUNT(order_promo_line.id) as usage_count'),
                DB::raw('SUM(order_promo_line.discount_amount) as total_discount'),
            )
            ->groupBy('promo.id', 'promo.code', 'promo.discount_type', 'promo.discount_amount')
            ->orderByDesc('usage_count')
            ->get();

        $summary = [
            'total_coupons_used' => $usages->sum('usage_count'),
            'total_discount'     => $usages->sum('total_discount'),
            'unique_coupons'     => $usages->count(),
            'top_coupon'         => $usages->first()?->code ?? '-',
        ];

        $trend = DB::table('order_promo_line')
            ->join('orders', 'orders.id', '=', 'order_promo_line.order_id')
            ->join('seller_orders', 'seller_orders.order_id', '=', 'orders.id')
            ->where('seller_orders.seller_id', $seller->id)
            ->whereBetween('order_promo_line.created_at', [$start, $end])
            ->whereNull('order_promo_line.deleted_at')
            ->selectRaw('DATE(order_promo_line.created_at) as date, COUNT(*) as count, SUM(order_promo_line.discount_amount) as discount')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json(compact('summary', 'usages', 'trend'));
    }
    
    public function salesReport(): View
{
    return view('seller.reports.sales');
}
// public function salesReportData(Request $request): JsonResponse
// {
//     $seller = $this->getSeller();

//     [$start, $end] = $this->dateRange($request);

//     $sales = SellerOrderItem::with([
//         'sellerOrder.order.user',
//         'orderItem',
//         'product',
//     ])
//     ->whereHas('sellerOrder', function ($q) use ($seller) {
//         $q->where('seller_id', $seller->id);
//     })
//     ->whereHas('orderItem', function ($q) {
//         $q->where('status', 'delivered');
//     })
//     ->whereBetween('created_at', [$start, $end])
//     ->get();

//     // Summary

//     $summary = [
//         'total_sales' => round(
//             $sales->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
//             2
//         ),

//         'total_orders' => $sales->count(),

//         'total_products_sold' => $sales->sum(
//             fn($i) => $i->orderItem?->quantity ?? 0
//         ),

//         'average_order_value' => round(
//             $sales->avg(fn($i) => $i->orderItem?->subtotal ?? 0),
//             2
//         ),
//     ];

//     // Date Wise Sales

//     $dateWiseSales = $sales
//         ->groupBy(fn($item) => $item->created_at->format('Y-m-d'))
//         ->map(function ($group, $date) {

//             return [
//                 'date' => $date,
//                 'orders' => $group->count(),

//                 'qty_sold' => $group->sum(
//                     fn($i) => $i->orderItem?->quantity ?? 0
//                 ),

//                 'sales_amount' => round(
//                     $group->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
//                     2
//                 ),
//             ];
//         })
//         ->values();

//     // Product Wise

//     $topProducts = $sales
//         ->groupBy('product_id')
//         ->map(function ($group) {

//             $product = $group->first()->product;

//             return [
//                 'product_name' => $product?->title ?? '-',

//                 'qty_sold' => $group->sum(
//                     fn($i) => $i->orderItem?->quantity ?? 0
//                 ),

//                 'sales_amount' => round(
//                     $group->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
//                     2
//                 ),
//             ];
//         })
//         ->sortByDesc('sales_amount')
//         ->values();

//     // Customer Wise

//     $customerSales = $sales
//         ->groupBy(function ($item) {
//             return $item->sellerOrder?->order?->user_id;
//         })
//         ->map(function ($group) {

//             $order = $group->first()->sellerOrder?->order;

//             return [
//                 'customer_name' => $order?->shipping_name ?? 'Guest',

//                 'email' => $order?->user?->email ?? '-',

//                 'orders' => $group->count(),

//                 'sales_amount' => round(
//                     $group->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
//                     2
//                 ),
//             ];
//         })
//         ->sortByDesc('sales_amount')
//         ->values();

//     // Order List

//     $orders = $sales->map(function ($item) {

//         return [

//             'date' => $item->created_at->format('Y-m-d'),

//             'order_id' => $item->sellerOrder?->order_id,

//             'customer' => $item->sellerOrder?->order?->shipping_name,

//             'product' => $item->product?->title,

//             'qty' => $item->orderItem?->quantity,

//             'amount' => $item->orderItem?->subtotal,

//             'payment_method' => $item->sellerOrder?->order?->payment_method,

//             'status' => $item->orderItem?->status,
//         ];
//     })->values();

//     return response()->json([
//         'summary' => $summary,
//         'dateWiseSales' => $dateWiseSales,
//         'topProducts' => $topProducts,
//         'customerSales' => $customerSales,
//         'orders' => $orders,
//     ]);
// }

public function salesReportData(Request $request): JsonResponse
{
    $seller = $this->getSeller();
    [$start, $end] = $this->dateRange($request);

    $sales = SellerOrderItem::with([
        'sellerOrder.order.user',
        'orderItem',
        'product.category',
        'product.brand',
    ])
    ->whereHas('sellerOrder', function ($q) use ($seller) {
        $q->where('seller_id', $seller->id);
    })
    ->whereHas('orderItem', function ($q) {
        $q->where('status', 'delivered');
    })
    ->whereBetween('created_at', [$start, $end])
    ->get();

    // 1. Summary
    $summary = [
        'total_sales' => round($sales->sum(fn($i) => $i->orderItem?->subtotal ?? 0), 2),
        'total_orders' => $sales->unique('seller_order_id')->count(),
        'total_products_sold' => (int) $sales->sum(fn($i) => $i->orderItem?->quantity ?? 0),
        'average_order_value' => $sales->unique('seller_order_id')->count() > 0 
            ? round($sales->sum(fn($i) => $i->orderItem?->subtotal ?? 0) / $sales->unique('seller_order_id')->count(), 2) 
            : 0,
    ];

    // 2. Date Wise Sales (Keys matched with JS: qty_sold, sales_amount)
    $dateWiseSales = $sales->groupBy(fn($item) => $item->created_at->format('Y-m-d'))
        ->map(fn($group, $date) => [
            'date' => $date,
            'orders' => $group->unique('seller_order_id')->count(),
            'qty_sold' => (int) $group->sum(fn($i) => $i->orderItem?->quantity ?? 0),
            'sales_amount' => round($group->sum(fn($i) => $i->orderItem?->subtotal ?? 0), 2),
        ])->values();

    // 3. Product Wise Sales (REnamed to productWiseSales to match JS)
    $productWiseSales = $sales->groupBy('product_id')
        ->map(function ($group) {
            $product = $group->first()->product;
            return [
                'product_name' => $product?->title ?? '-',
                'category' => $product?->category?->title ?? '-',
                'brand' => $product?->brand?->title ?? '-',
                'qty_sold' => (int) $group->sum(fn($i) => $i->orderItem?->quantity ?? 0),
                'sales_amount' => round($group->sum(fn($i) => $i->orderItem?->subtotal ?? 0), 2),
            ];
        })->sortByDesc('sales_amount')->values();

    // 4. Customer Wise Sales (Keys matched with JS: customer_name, sales_amount)
    $customerSales = $sales->groupBy(fn($item) => $item->sellerOrder?->order?->user_id)
        ->map(function ($group) {
            $order = $group->first()->sellerOrder?->order;
            return [
                'customer_name' => $order?->shipping_name ?? ($order?->user?->name ?? 'Guest'),
                'email' => $order?->user?->email ?? '-',
                'orders' => $group->unique('seller_order_id')->count(),
                'sales_amount' => round($group->sum(fn($i) => $i->orderItem?->subtotal ?? 0), 2),
            ];
        })->sortByDesc('sales_amount')->values();

    // 5. Detailed Orders (Key matched with JS: payment_method)
    $orders = $sales->map(fn($item) => [
        'date' => $item->created_at->format('Y-m-d'),
        'order_id' => (string) $item->sellerOrder?->order_id,
        'customer' => $item->sellerOrder?->order?->shipping_name ?? 'Guest',
        'product' => $item->product?->title ?? '-',
        'category' => $item->product?->category?->title ?? '-',
        'brand' => $item->product?->brand?->title ?? '-',
        'qty' => (int) ($item->orderItem?->quantity ?? 0),
        'amount' => round($item->orderItem?->subtotal ?? 0, 2),
        'payment_method' => strtoupper($item->sellerOrder?->order?->payment_method ?? 'COD'),
    ])->values();

    return response()->json([
        'summary' => $summary,
        'dateWiseSales' => $dateWiseSales,
        'productWiseSales' => $productWiseSales, // Matches JS loop
        'customerSales' => $customerSales,       // Matches JS loop
        'orders' => $orders,                     // Matches JS loop
    ]);
}

}