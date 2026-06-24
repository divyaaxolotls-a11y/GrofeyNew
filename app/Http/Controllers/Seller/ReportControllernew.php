<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\DeliveryBoy;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SellerOrder;
use App\Models\SellerOrderItem;
use App\Models\User;
use App\Services\CurrencyService;
use App\Traits\PanelAware;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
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

    protected function dateRange(Request $request): array
    {
        $range = $request->get('range', '30');
        $from  = $request->get('from');
        $to    = $request->get('to');

        if ($from && $to) {
            return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
        }

        $end   = Carbon::now()->endOfDay();
        $start = match ((string) $range) {
            '7'   => Carbon::now()->subDays(7)->startOfDay(),
            '90'  => Carbon::now()->subDays(90)->startOfDay(),
            '365' => Carbon::now()->subDays(365)->startOfDay(),
            default => Carbon::now()->subDays(30)->startOfDay(),
        };

        return [$start, $end];
    }

    // ═══════════════════════════════════════════════════════════
    // 1. SALES REPORTS
    // ═══════════════════════════════════════════════════════════

    // 1a. Overall Sales Report
    public function salesReport(): View
    {
        return view('seller.reports.sales');
    }

    public function salesReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $items = SellerOrderItem::with(['sellerOrder.order', 'orderItem', 'product'])
            ->whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->whereBetween('created_at', [$start, $end])
            ->get();

        $delivered = $items->filter(fn($i) => $i->orderItem?->status === 'delivered');

        // Daily trend
        $trend = $items->groupBy(fn($i) => $i->created_at->format('Y-m-d'))
            ->map(fn($g, $date) => [
                'date'     => $date,
                'orders'   => $g->count(),
                'revenue'  => $g->filter(fn($i) => $i->orderItem?->status === 'delivered')
                               ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
                'quantity' => $g->sum(fn($i) => $i->orderItem?->quantity ?? 0),
            ])->values();

        // Payment method breakdown
        $paymentBreakdown = $items->groupBy(fn($i) => $i->sellerOrder?->order?->payment_method ?? 'unknown')
            ->map(fn($g, $m) => [
                'method'  => $m,
                'count'   => $g->count(),
                'revenue' => $g->filter(fn($i) => $i->orderItem?->status === 'delivered')
                              ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
            ])->values();

        $summary = [
            'total_orders'    => $items->count(),
            'total_revenue'   => $delivered->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
            'total_quantity'  => $delivered->sum(fn($i) => $i->orderItem?->quantity ?? 0),
            'avg_order_value' => $delivered->count()
                ? round($delivered->sum(fn($i) => $i->orderItem?->subtotal ?? 0) / $delivered->count(), 2)
                : 0,
            'delivery_charges' => $delivered->sum(fn($i) => $i->sellerOrder?->order?->delivery_charge ?? 0),
        ];

        return response()->json(compact('summary', 'trend', 'paymentBreakdown'));
    }

    // 1b. Category-wise Sales Report
    public function categorySalesReport(): View
    {
        return view('seller.reports.category-sales');
    }

    public function categorySalesData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('seller_order_items as soi')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->join('order_items as oi', 'oi.id', '=', 'soi.order_item_id')
            ->join('products as p', 'p.id', '=', 'soi.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->where('so.seller_id', $seller->id)
            ->where('oi.status', 'delivered')
            ->whereBetween('soi.created_at', [$start, $end])
            ->select(
                'c.id as category_id',
                'c.name as category',
                'parent.name as parent_category',
                DB::raw('COUNT(soi.id) as total_orders'),
                DB::raw('SUM(oi.quantity) as total_qty'),
                DB::raw('SUM(oi.subtotal) as total_revenue')
            )
            ->groupBy('c.id', 'c.name', 'parent.name')
            ->orderByDesc('total_revenue')
            ->get();

        $summary = [
            'total_categories' => $rows->count(),
            'top_category'     => $rows->first()?->category ?? '-',
            'total_revenue'    => $rows->sum('total_revenue'),
            'total_orders'     => $rows->sum('total_orders'),
        ];

        return response()->json(compact('summary', 'rows'));
    }

    // 1c. Variant/Attribute-wise (Option-wise) Sales Report
    public function variantSalesReport(): View
    {
        return view('seller.reports.variant-sales');
    }

    public function variantSalesData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('seller_order_items as soi')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->join('order_items as oi', 'oi.id', '=', 'soi.order_item_id')
            ->join('products as p', 'p.id', '=', 'soi.product_id')
            ->join('product_variants as pv', 'pv.id', '=', 'oi.product_variant_id')
            ->where('so.seller_id', $seller->id)
            ->where('oi.status', 'delivered')
            ->whereBetween('soi.created_at', [$start, $end])
            ->select(
                'p.title as product',
                'pv.id as variant_id',
                'pv.title as variant',
                'pv.sku',
                DB::raw('SUM(oi.quantity) as qty_sold'),
                DB::raw('SUM(oi.subtotal) as revenue'),
                DB::raw('COUNT(soi.id) as order_count')
            )
            ->groupBy('p.title', 'pv.id', 'pv.title', 'pv.sku')
            ->orderByDesc('qty_sold')
            ->get();

        // Attribute breakdown (size, color etc.)
        $attributeBreakdown = DB::table('product_variant_attributes as pva')
            ->join('global_product_attributes as ga', 'ga.id', '=', 'pva.attribute_id')
            ->join('global_product_attribute_values as gav', 'gav.id', '=', 'pva.attribute_value_id')
            ->join('product_variants as pv', 'pv.id', '=', 'pva.product_variant_id')
            ->join('order_items as oi', 'oi.product_variant_id', '=', 'pv.id')
            ->join('seller_order_items as soi', 'soi.order_item_id', '=', 'oi.id')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->where('so.seller_id', $seller->id)
            ->where('oi.status', 'delivered')
            ->whereBetween('soi.created_at', [$start, $end])
            ->select(
                'ga.name as attribute',
                'gav.value',
                DB::raw('SUM(oi.quantity) as qty_sold'),
                DB::raw('SUM(oi.subtotal) as revenue')
            )
            ->groupBy('ga.name', 'gav.value')
            ->orderByDesc('qty_sold')
            ->get();

        $summary = [
            'top_variant'   => $rows->first()?->variant ?? '-',
            'top_product'   => $rows->first()?->product ?? '-',
            'total_revenue' => $rows->sum('revenue'),
            'total_qty'     => $rows->sum('qty_sold'),
        ];

        return response()->json(compact('summary', 'rows', 'attributeBreakdown'));
    }

    // 1d. Customer-wise Sales Report
    public function customerSalesReport(): View
    {
        return view('seller.reports.customer-sales');
    }

    public function customerSalesData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->select(
                'u.id as user_id',
                'u.name',
                'u.email',
                'u.phone',
                DB::raw('COUNT(so.id) as total_orders'),
                DB::raw('SUM(so.total_price) as total_spent'),
                DB::raw('MAX(so.created_at) as last_order'),
                DB::raw('AVG(so.total_price) as avg_order_value')
            )
            ->groupBy('u.id', 'u.name', 'u.email', 'u.phone')
            ->orderByDesc('total_spent')
            ->get();

        $summary = [
            'total_customers' => $rows->count(),
            'total_revenue'   => $rows->sum('total_spent'),
            'top_customer'    => $rows->first()?->name ?? '-',
            'avg_per_customer'=> $rows->count() ? round($rows->sum('total_spent') / $rows->count(), 2) : 0,
        ];

        return response()->json(compact('summary', 'rows'));
    }

    // ═══════════════════════════════════════════════════════════
    // 2. INVENTORY REPORTS
    // ═══════════════════════════════════════════════════════════

    // 2a. Full Inventory Report (Low Stock + Out of Stock + Selling + Purchase)
    public function inventoryReport(): View
    {
        return view('seller.reports.inventory');
    }

    public function inventoryData(Request $request): JsonResponse
    {
        $seller    = $this->getSeller();
        $threshold = (int) $request->get('threshold', 10);
        $filter    = $request->get('filter', 'all'); // all | low | out | category

        $query = DB::table('store_product_variants as spv')
            ->join('product_variants as pv', 'pv.id', '=', 'spv.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as parent', 'parent.id', '=', 'c.parent_id')
            ->where('p.seller_id', $seller->id)
            ->whereNull('spv.deleted_at')
            ->select(
                'p.id as product_id',
                'p.title as product',
                'p.hsn_code',
                'pv.id as variant_id',
                'pv.title as variant',
                'pv.sku',
                'spv.store_id',
                'spv.stock',
                'spv.price',
                'spv.mrp',
                'c.name as category',
                'parent.name as parent_category'
            );

        if ($filter === 'low') {
            $query->where('spv.stock', '>', 0)->where('spv.stock', '<=', $threshold);
        } elseif ($filter === 'out') {
            $query->where('spv.stock', 0);
        }

        $rows = $query->orderBy('spv.stock')->get();

        // Category-wise stock breakdown
        $categoryBreakdown = $rows->groupBy('category')->map(fn($g, $cat) => [
            'category'    => $cat,
            'total_items' => $g->count(),
            'out_of_stock'=> $g->where('stock', 0)->count(),
            'low_stock'   => $g->filter(fn($r) => $r->stock > 0 && $r->stock <= $threshold)->count(),
            'total_stock' => $g->sum('stock'),
        ])->values();

        $summary = [
            'total_variants' => $rows->count(),
            'in_stock'       => $rows->where('stock', '>', $threshold)->count(),
            'low_stock'      => $rows->filter(fn($r) => $r->stock > 0 && $r->stock <= $threshold)->count(),
            'out_of_stock'   => $rows->where('stock', 0)->count(),
            'total_stock_value' => $rows->sum(fn($r) => ($r->stock ?? 0) * ($r->price ?? 0)),
        ];

        return response()->json(compact('summary', 'rows', 'categoryBreakdown'));
    }

    // 2b. Selling Report (what's selling, velocity)
    public function sellingReport(): View
    {
        return view('seller.reports.selling');
    }

    public function sellingData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('seller_order_items as soi')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->join('order_items as oi', 'oi.id', '=', 'soi.order_item_id')
            ->join('products as p', 'p.id', '=', 'soi.product_id')
            ->join('product_variants as pv', 'pv.id', '=', 'oi.product_variant_id')
            ->join('store_product_variants as spv', fn($j) =>
                $j->on('spv.product_variant_id', '=', 'pv.id')
                  ->on('spv.store_id', '=', 'so.store_id')
            )
            ->where('so.seller_id', $seller->id)
            ->whereBetween('soi.created_at', [$start, $end])
            ->select(
                'p.id as product_id',
                'p.title as product',
                'pv.title as variant',
                'pv.sku',
                'spv.stock as current_stock',
                DB::raw('SUM(CASE WHEN oi.status = "delivered" THEN oi.quantity ELSE 0 END) as qty_sold'),
                DB::raw('SUM(CASE WHEN oi.status = "delivered" THEN oi.subtotal ELSE 0 END) as revenue'),
                DB::raw('SUM(CASE WHEN oi.status = "cancelled" THEN oi.quantity ELSE 0 END) as qty_cancelled'),
                DB::raw('SUM(CASE WHEN oi.status = "returned" THEN oi.quantity ELSE 0 END) as qty_returned')
            )
            ->groupBy('p.id', 'p.title', 'pv.title', 'pv.sku', 'spv.stock')
            ->orderByDesc('qty_sold')
            ->get();

        $summary = [
            'total_products_sold' => $rows->count(),
            'total_qty_sold'      => $rows->sum('qty_sold'),
            'total_revenue'       => $rows->sum('revenue'),
            'total_returned'      => $rows->sum('qty_returned'),
            'total_cancelled'     => $rows->sum('qty_cancelled'),
        ];

        return response()->json(compact('summary', 'rows'));
    }

    // ═══════════════════════════════════════════════════════════
    // 3. CUSTOMER REPORTS
    // ═══════════════════════════════════════════════════════════

    // 3a. Top Customers (date-wise)
    public function topCustomersReport(): View
    {
        return view('seller.reports.top-customers');
    }

    public function topCustomersData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $limit = (int) $request->get('limit', 20);

        $rows = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->select(
                'u.id',
                'u.name',
                'u.email',
                'u.phone',
                DB::raw('COUNT(so.id) as total_orders'),
                DB::raw('SUM(so.total_price) as total_spent'),
                DB::raw('MAX(so.created_at) as last_order_date'),
                DB::raw('MIN(so.created_at) as first_order_date'),
                DB::raw('AVG(so.total_price) as avg_order_value')
            )
            ->groupBy('u.id', 'u.name', 'u.email', 'u.phone')
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get();

        // Daily trend of top customer orders
        $trend = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $seller->id)
            ->whereIn('o.user_id', $rows->pluck('id'))
            ->whereBetween('so.created_at', [$start, $end])
            ->selectRaw('DATE(so.created_at) as date, COUNT(*) as orders, SUM(so.total_price) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $summary = [
            'total_top_customers' => $rows->count(),
            'total_revenue'       => $rows->sum('total_spent'),
            'highest_spender'     => $rows->first()?->name ?? '-',
            'highest_amount'      => $rows->first()?->total_spent ?? 0,
        ];

        return response()->json(compact('summary', 'rows', 'trend'));
    }

    // 3b. Per Customer Promo Usage Report
    public function customerPromoReport(): View
    {
        return view('seller.reports.customer-promo');
    }

    public function customerPromoData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('order_promo_line as opl')
            ->join('orders as o', 'o.id', '=', 'opl.order_id')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('promo as pr', 'pr.id', '=', 'opl.promo_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('opl.created_at', [$start, $end])
            ->whereNull('opl.deleted_at')
            ->select(
                'u.id as user_id',
                'u.name',
                'u.email',
                'pr.code as promo_code',
                'pr.discount_type',
                DB::raw('COUNT(opl.id) as usage_count'),
                DB::raw('SUM(opl.discount_amount) as total_discount'),
                DB::raw('MAX(opl.created_at) as last_used')
            )
            ->groupBy('u.id', 'u.name', 'u.email', 'pr.code', 'pr.discount_type')
            ->orderByDesc('usage_count')
            ->get();

        $summary = [
            'total_customers_used' => $rows->groupBy('user_id')->count(),
            'total_promo_uses'     => $rows->sum('usage_count'),
            'total_discount_given' => $rows->sum('total_discount'),
            'most_used_promo'      => $rows->sortByDesc('usage_count')->first()?->promo_code ?? '-',
        ];

        return response()->json(compact('summary', 'rows'));
    }

    // 3c. Customer Trend Report
    public function customerTrendReport(): View
    {
        return view('seller.reports.customer-trend');
    }

    public function customerTrendData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // New vs Returning customers per day
        $allOrders = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->select('o.user_id', 'so.created_at')
            ->orderBy('so.created_at')
            ->get();

        $firstOrderMap = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $seller->id)
            ->select('o.user_id', DB::raw('MIN(so.created_at) as first_order'))
            ->groupBy('o.user_id')
            ->pluck('first_order', 'user_id');

        $trend = $allOrders->groupBy(fn($o) => Carbon::parse($o->created_at)->format('Y-m-d'))
            ->map(fn($g, $date) => [
                'date'      => $date,
                'total'     => $g->count(),
                'new'       => $g->filter(fn($o) =>
                    Carbon::parse($firstOrderMap[$o->user_id] ?? $o->created_at)->format('Y-m-d') === $date
                )->count(),
                'returning' => $g->filter(fn($o) =>
                    Carbon::parse($firstOrderMap[$o->user_id] ?? $o->created_at)->format('Y-m-d') !== $date
                )->count(),
            ])->values();

        // Segment breakdown
        $segments = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->where('so.seller_id', $seller->id)
            ->select('o.user_id', DB::raw('COUNT(so.id) as order_count'), DB::raw('SUM(so.total_price) as total_spent'))
            ->groupBy('o.user_id')
            ->get();

        $segmentSummary = [
            'vip'      => $segments->filter(fn($s) => $s->total_spent >= 5000)->count(),
            'regular'  => $segments->filter(fn($s) => $s->order_count >= 3 && $s->total_spent < 5000)->count(),
            'new'      => $segments->filter(fn($s) => $s->order_count === 1)->count(),
            'at_risk'  => $segments->filter(fn($s) => $s->order_count >= 2 && $s->order_count < 3)->count(),
        ];

        $summary = [
            'total_unique_customers' => $segments->count(),
            'new_customers'          => $segmentSummary['new'],
            'returning_customers'    => $segments->filter(fn($s) => $s->order_count > 1)->count(),
        ];

        return response()->json(compact('summary', 'trend', 'segmentSummary'));
    }

    // 3d. Segment-wise Customer Report
    public function customerSegmentReport(): View
    {
        return view('seller.reports.customer-segment');
    }

    public function customerSegmentData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $customers = DB::table('seller_orders as so')
            ->join('orders as o', 'o.id', '=', 'so.order_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('so.seller_id', $seller->id)
            ->select(
                'u.id', 'u.name', 'u.email', 'u.phone',
                DB::raw('COUNT(so.id) as order_count'),
                DB::raw('SUM(so.total_price) as total_spent'),
                DB::raw('MAX(so.created_at) as last_order')
            )
            ->groupBy('u.id', 'u.name', 'u.email', 'u.phone')
            ->get()
            ->map(function ($c) {
                $daysSinceLastOrder = Carbon::parse($c->last_order)->diffInDays(now());
                $segment = match (true) {
                    $c->total_spent >= 5000                              => 'VIP',
                    $c->order_count >= 5                                 => 'Loyal',
                    $c->order_count >= 3 && $c->total_spent >= 1000     => 'Regular',
                    $c->order_count === 1 && $daysSinceLastOrder <= 30  => 'New',
                    $daysSinceLastOrder > 60                             => 'At Risk',
                    default                                              => 'Occasional',
                };
                return array_merge((array) $c, ['segment' => $segment, 'days_since_last_order' => $daysSinceLastOrder]);
            });

        $segmentGroups = $customers->groupBy('segment')->map(fn($g, $seg) => [
            'segment'       => $seg,
            'count'         => $g->count(),
            'total_revenue' => $g->sum('total_spent'),
            'avg_spent'     => round($g->avg('total_spent'), 2),
        ])->values();

        $summary = [
            'total_customers' => $customers->count(),
            'vip_count'       => $customers->where('segment', 'VIP')->count(),
            'loyal_count'     => $customers->where('segment', 'Loyal')->count(),
            'at_risk_count'   => $customers->where('segment', 'At Risk')->count(),
            'new_count'       => $customers->where('segment', 'New')->count(),
        ];

        return response()->json(compact('summary', 'segmentGroups', 'customers'));
    }

    // ═══════════════════════════════════════════════════════════
    // 4. GST / INVOICE REPORT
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
                'pv.sku',
                'oi.quantity',
                'oi.price',
                'oi.subtotal',
                'pt.tax_percent',
                DB::raw('ROUND(oi.subtotal * pt.tax_percent / (100 + pt.tax_percent), 2) as tax_amount'),
                DB::raw('ROUND(oi.subtotal - (oi.subtotal * pt.tax_percent / (100 + pt.tax_percent)), 2) as taxable_amount')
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

    // ═══════════════════════════════════════════════════════════
    // 5. PROMO CODE / VOUCHER REPORTS
    // ═══════════════════════════════════════════════════════════

    public function promoReport(): View
    {
        return view('seller.reports.promo');
    }

    public function promoData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // All promo usage
        $promos = DB::table('order_promo_line as opl')
            ->join('promo as pr', 'pr.id', '=', 'opl.promo_id')
            ->join('orders as o', 'o.id', '=', 'opl.order_id')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('opl.created_at', [$start, $end])
            ->whereNull('opl.deleted_at')
            ->select(
                'pr.id as promo_id',
                'pr.code',
                'pr.discount_type',
                'pr.discount_amount as discount_value',
                'pr.min_order_amount',
                'pr.max_uses',
                DB::raw('COUNT(DISTINCT opl.order_id) as usage_count'),
                DB::raw('COUNT(DISTINCT o.user_id) as unique_users'),
                DB::raw('SUM(opl.discount_amount) as total_discount'),
                DB::raw('SUM(so.total_price) as total_order_value')
            )
            ->groupBy('pr.id', 'pr.code', 'pr.discount_type', 'pr.discount_amount', 'pr.min_order_amount', 'pr.max_uses')
            ->orderByDesc('usage_count')
            ->get();

        // Cashback report
        $cashback = DB::table('wallet_transactions as wt')
            ->join('users as u', 'u.id', '=', 'wt.user_id')
            ->where('wt.transaction_type', 'cashback')
            ->whereBetween('wt.created_at', [$start, $end])
            ->select(
                'u.name',
                'u.email',
                'wt.amount',
                'wt.description',
                'wt.created_at'
            )
            ->orderByDesc('wt.amount')
            ->get();

        // Daily usage trend
        $trend = DB::table('order_promo_line as opl')
            ->join('orders as o', 'o.id', '=', 'opl.order_id')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('opl.created_at', [$start, $end])
            ->whereNull('opl.deleted_at')
            ->selectRaw('DATE(opl.created_at) as date, COUNT(*) as usages, SUM(opl.discount_amount) as discount')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $summary = [
            'total_promos_used'   => $promos->sum('usage_count'),
            'unique_promo_codes'  => $promos->count(),
            'total_discount'      => $promos->sum('total_discount'),
            'total_cashback'      => $cashback->sum('amount'),
            'top_promo'           => $promos->first()?->code ?? '-',
        ];

        return response()->json(compact('summary', 'promos', 'cashback', 'trend'));
    }

    // ═══════════════════════════════════════════════════════════
    // 6. NOTIFICATION REPORT
    // ═══════════════════════════════════════════════════════════

    public function notificationReport(): View
    {
        return view('seller.reports.notification');
    }

    public function notificationData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // Notifications sent by this seller
        $notifications = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->whereBetween('created_at', [$start, $end])
            ->whereRaw("JSON_EXTRACT(data, '$.seller_id') = ?", [$seller->id])
            ->select('id', 'type', 'data', 'read_at', 'created_at')
            ->get();

        $total     = $notifications->count();
        $readCount = $notifications->whereNotNull('read_at')->count();
        $unread    = $total - $readCount;

        // Group by notification type
        $byType = $notifications->groupBy(fn($n) => class_basename($n->type))
            ->map(fn($g, $type) => [
                'type'      => $type,
                'sent'      => $g->count(),
                'read'      => $g->whereNotNull('read_at')->count(),
                'read_rate' => $g->count() ? round($g->whereNotNull('read_at')->count() / $g->count() * 100, 1) : 0,
            ])->values();

        // Daily trend
        $trend = $notifications->groupBy(fn($n) => Carbon::parse($n->created_at)->format('Y-m-d'))
            ->map(fn($g, $date) => [
                'date'  => $date,
                'sent'  => $g->count(),
                'read'  => $g->whereNotNull('read_at')->count(),
            ])->values();

        $summary = [
            'total_sent'  => $total,
            'total_read'  => $readCount,
            'total_unread'=> $unread,
            'open_rate'   => $total ? round($readCount / $total * 100, 1) : 0,
        ];

        return response()->json(compact('summary', 'byType', 'trend'));
    }

    // ═══════════════════════════════════════════════════════════
    // 7. DELIVERY BOY REPORT
    // ═══════════════════════════════════════════════════════════

    public function deliveryBoyReport(): View
    {
        return view('seller.reports.delivery-boy');
    }

    public function deliveryBoyData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        $rows = DB::table('orders as o')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('delivery_boys as db', 'db.id', '=', 'o.delivery_boy_id')
            ->join('users as u', 'u.id', '=', 'db.user_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('o.created_at', [$start, $end])
            ->whereNotNull('o.delivery_boy_id')
            ->select(
                'db.id as delivery_boy_id',
                'u.name as delivery_boy',
                'u.phone',
                DB::raw('COUNT(DISTINCT o.id) as total_orders'),
                DB::raw('SUM(CASE WHEN oi.status = "delivered" THEN 1 ELSE 0 END) as delivered'),
                DB::raw('SUM(CASE WHEN oi.status = "cancelled" THEN 1 ELSE 0 END) as cancelled'),
                DB::raw('AVG(TIMESTAMPDIFF(MINUTE, o.created_at, o.delivered_at)) as avg_delivery_minutes'),
                DB::raw('AVG(db.rating) as avg_rating')
            )
            ->groupBy('db.id', 'u.name', 'u.phone')
            ->orderByDesc('delivered')
            ->get()
            ->map(function ($row) {
                $row->delivery_rate = $row->total_orders
                    ? round($row->delivered / $row->total_orders * 100, 1) : 0;
                $row->avg_delivery_time = $row->avg_delivery_minutes
                    ? round($row->avg_delivery_minutes) . ' min' : 'N/A';
                return $row;
            });

        // Per delivery boy daily trend
        $trend = DB::table('orders as o')
            ->join('seller_orders as so', 'so.order_id', '=', 'o.id')
            ->join('delivery_boys as db', 'db.id', '=', 'o.delivery_boy_id')
            ->join('users as u', 'u.id', '=', 'db.user_id')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('o.created_at', [$start, $end])
            ->whereNotNull('o.delivery_boy_id')
            ->selectRaw('DATE(o.created_at) as date, u.name as delivery_boy, COUNT(*) as orders')
            ->groupBy('date', 'u.name')
            ->orderBy('date')
            ->get();

        $summary = [
            'total_delivery_boys'  => $rows->count(),
            'total_delivered'      => $rows->sum('delivered'),
            'avg_delivery_rate'    => $rows->count() ? round($rows->avg('delivery_rate'), 1) : 0,
            'best_performer'       => $rows->sortByDesc('delivered')->first()?->delivery_boy ?? '-',
            'avg_rating'           => $rows->count() ? round($rows->avg('avg_rating'), 2) : 0,
        ];

        return response()->json(compact('summary', 'rows', 'trend'));
    }

    // ═══════════════════════════════════════════════════════════
    // 8. ORDER REPORT (Enhanced)
    // ═══════════════════════════════════════════════════════════

    public function orderReport(): View
    {
        return view('seller.reports.order');
    }

    public function orderReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $status      = $request->get('status');
        $paymentType = $request->get('payment_type');

        $query = SellerOrderItem::with(['sellerOrder.order', 'orderItem', 'product'])
            ->whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->whereBetween('created_at', [$start, $end]);

        if ($status)      { $query->whereHas('orderItem', fn($q) => $q->where('status', $status)); }
        if ($paymentType) { $query->whereHas('sellerOrder.order', fn($q) => $q->where('payment_method', $paymentType)); }

        $items = $query->get();

        $summary = [
            'total'            => $items->count(),
            'pending'          => $items->filter(fn($i) => $i->orderItem?->status === 'pending')->count(),
            'processing'       => $items->filter(fn($i) => $i->orderItem?->status === 'processing')->count(),
            'accepted'         => $items->filter(fn($i) => $i->orderItem?->status === 'accepted')->count(),
            'out_for_delivery' => $items->filter(fn($i) => $i->orderItem?->status === 'out_for_delivery')->count(),
            'delivered'        => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')->count(),
            'cancelled'        => $items->filter(fn($i) => $i->orderItem?->status === 'cancelled')->count(),
            'returned'         => $items->filter(fn($i) => $i->orderItem?->status === 'returned')->count(),
            'revenue'          => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')
                                        ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
            'delivery_charges' => $items->filter(fn($i) => $i->orderItem?->status === 'delivered')
                                        ->sum(fn($i) => $i->sellerOrder?->order?->delivery_charge ?? 0),
            'cancelled_value'  => $items->filter(fn($i) => $i->orderItem?->status === 'cancelled')
                                        ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
        ];

        $trend = $items->groupBy(fn($i) => $i->created_at->format('Y-m-d'))
            ->map(fn($g, $date) => [
                'date'      => $date,
                'total'     => $g->count(),
                'delivered' => $g->filter(fn($i) => $i->orderItem?->status === 'delivered')->count(),
                'cancelled' => $g->filter(fn($i) => $i->orderItem?->status === 'cancelled')->count(),
                'revenue'   => $g->filter(fn($i) => $i->orderItem?->status === 'delivered')
                                 ->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
            ])->values();

        $statusBreakdown  = $items->groupBy(fn($i) => $i->orderItem?->status ?? 'unknown')
            ->map(fn($g, $s) => ['status' => $s, 'count' => $g->count(),
                'value' => $g->sum(fn($i) => $i->orderItem?->subtotal ?? 0)])
            ->values();

        $paymentBreakdown = $items->groupBy(fn($i) => $i->sellerOrder?->order?->payment_method ?? 'unknown')
            ->map(fn($g, $m) => ['method' => $m, 'count' => $g->count()])
            ->values();

        $rows = $query->latest()->take(50)->get()->map(fn($i) => [
            'order_id'  => $i->sellerOrder?->order_id,
            'customer'  => $i->sellerOrder?->order?->shipping_name,
            'product'   => $i->product?->title,
            'qty'       => $i->orderItem?->quantity,
            'subtotal'  => $i->orderItem?->subtotal,
            'payment'   => $i->sellerOrder?->order?->payment_method,
            'status'    => $i->orderItem?->status,
            'date'      => $i->created_at->format('Y-m-d H:i'),
        ]);

        return response()->json(compact('summary', 'trend', 'statusBreakdown', 'paymentBreakdown', 'rows'));
    }

    // ═══════════════════════════════════════════════════════════
    // 9. TARGET REPORT
    // ═══════════════════════════════════════════════════════════

    public function targetReport(): View
    {
        return view('seller.reports.target');
    }

    public function targetData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);

        // Actual revenue in period
        $actual = DB::table('seller_orders as so')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->sum('total_price');

        // Actual orders
        $actualOrders = DB::table('seller_orders as so')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->count();

        // Targets (from seller_targets table if exists, else use request input)
        $revenueTarget = $request->get('revenue_target', 0);
        $orderTarget   = $request->get('order_target', 0);

        // Daily actuals
        $dailyActual = DB::table('seller_orders as so')
            ->where('so.seller_id', $seller->id)
            ->whereBetween('so.created_at', [$start, $end])
            ->selectRaw('DATE(so.created_at) as date, SUM(total_price) as revenue, COUNT(*) as orders')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Category-wise target vs actual
        $categoryActual = DB::table('seller_order_items as soi')
            ->join('seller_orders as so', 'so.id', '=', 'soi.seller_order_id')
            ->join('order_items as oi', 'oi.id', '=', 'soi.order_item_id')
            ->join('products as p', 'p.id', '=', 'soi.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->where('so.seller_id', $seller->id)
            ->where('oi.status', 'delivered')
            ->whereBetween('soi.created_at', [$start, $end])
            ->select('c.name as category', DB::raw('SUM(oi.subtotal) as revenue'), DB::raw('COUNT(*) as orders'))
            ->groupBy('c.name')
            ->orderByDesc('revenue')
            ->get();

        $revenueAchieved = $revenueTarget > 0 ? round($actual / $revenueTarget * 100, 1) : 0;
        $ordersAchieved  = $orderTarget > 0 ? round($actualOrders / $orderTarget * 100, 1) : 0;

        $summary = [
            'revenue_target'    => $revenueTarget,
            'actual_revenue'    => $actual,
            'revenue_gap'       => max(0, $revenueTarget - $actual),
            'revenue_achieved'  => $revenueAchieved,
            'order_target'      => $orderTarget,
            'actual_orders'     => $actualOrders,
            'order_gap'         => max(0, $orderTarget - $actualOrders),
            'orders_achieved'   => $ordersAchieved,
            'target_hit'        => $revenueAchieved >= 100,
        ];

        return response()->json(compact('summary', 'dailyActual', 'categoryActual'));
    }

    // ═══════════════════════════════════════════════════════════
    // EXISTING REPORTS (kept from original)
    // ═══════════════════════════════════════════════════════════

    public function customerReport(): View  { return view('seller.reports.customer'); }
    public function productDemandReport(): View { return view('seller.reports.product-demand'); }
    public function unsoldProductsReport(): View { return view('seller.reports.unsold-products'); }
    public function walletReport(): View    { return view('seller.reports.wallet'); }
    public function stockReport(): View     { return view('seller.reports.stock'); }
    public function inactiveCustomersReport(): View { return view('seller.reports.inactive-customers'); }
    public function couponReport(): View    { return view('seller.reports.coupon'); }

    public function customerReportData_old(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $customerData = SellerOrder::where('seller_id', $seller->id)
            ->whereBetween('created_at', [$start, $end])
            ->with('order.user')->get()
            ->groupBy(fn($so) => $so->order?->user_id)
            ->map(function ($orders, $userId) {
                $user = $orders->first()?->order?->user;
                return ['user_id' => $userId, 'name' => $user?->name ?? 'Guest',
                    'email' => $user?->email ?? '-', 'phone' => $user?->phone ?? '-',
                    'order_count' => $orders->count(), 'total_spent' => $orders->sum('total_price'),
                    'last_order' => $orders->max('created_at') ? Carbon::parse($orders->max('created_at'))->format('Y-m-d') : '-',
                    'type' => $orders->count() >= 3 ? 'repeat' : 'new'];
            })->values();
        $summary = ['total' => $customerData->count(), 'new' => $customerData->where('type', 'new')->count(),
            'repeat' => $customerData->where('type', 'repeat')->count(),
            'top_spender' => $customerData->sortByDesc('total_spent')->first()['name'] ?? '-',
            'avg_order_val' => $customerData->count() ? round($customerData->sum('total_spent') / $customerData->sum('order_count'), 2) : 0];
        $topCustomers = $customerData->sortByDesc('total_spent')->take(10)->values();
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


    public function productDemandData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $items = SellerOrderItem::with(['product', 'orderItem'])
            ->whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->whereBetween('created_at', [$start, $end])
            ->whereHas('orderItem', fn($q) => $q->where('status', 'delivered'))->get();
        $productData = $items->groupBy('product_id')->map(function ($group) {
            $product = $group->first()?->product;
            return ['product_id' => $product?->id, 'name' => $product?->title ?? 'Unknown',
                'qty_sold' => $group->sum(fn($i) => $i->orderItem?->quantity ?? 0),
                'revenue' => $group->sum(fn($i) => $i->orderItem?->subtotal ?? 0),
                'orders' => $group->count()];
        })->sortByDesc('qty_sold')->values();
        $summary = ['total_products' => $productData->count(), 'total_qty_sold' => $productData->sum('qty_sold'),
            'total_revenue' => $productData->sum('revenue'), 'top_product' => $productData->first()['name'] ?? '-'];
        return response()->json(compact('summary', 'productData',
            'highDemand', 'lowDemand') + ['highDemand' => $productData->take(10)->values(),
            'lowDemand' => $productData->sortBy('qty_sold')->take(10)->values()]);
    }

    public function unsoldProductsData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $days = (int) $request->get('days', 30);
        $cutoff = Carbon::now()->subDays($days);
        $soldProductIds = SellerOrderItem::whereHas('sellerOrder', fn($q) => $q->where('seller_id', $seller->id))
            ->where('created_at', '>=', $cutoff)->pluck('product_id')->unique();
        $unsoldProducts = Product::where('seller_id', $seller->id)->whereNotIn('id', $soldProductIds)
            ->select('id', 'title', 'created_at', 'status')->get()->map(function ($p) {
                $lastSale = SellerOrderItem::where('product_id', $p->id)->latest()->value('created_at');
                return ['id' => $p->id, 'name' => $p->title, 'status' => $p->status,
                    'created_at' => $p->created_at->format('Y-m-d'),
                    'last_sold' => $lastSale ? Carbon::parse($lastSale)->format('Y-m-d') : 'Never',
                    'days_unsold' => $lastSale ? Carbon::parse($lastSale)->diffInDays(now()) : 'N/A'];
            });
        return response()->json(['summary' => ['total_products' => $unsoldProducts->count(),
            'never_sold' => $unsoldProducts->where('last_sold', 'Never')->count(), 'cutoff_days' => $days],
            'unsoldProducts' => $unsoldProducts]);
    }

    public function walletReportData(Request $request): JsonResponse
    {
        [$start, $end] = $this->dateRange($request);
        $userId = auth()->id();
        $transactions = DB::table('wallet_transactions')->where('user_id', $userId)
            ->whereBetween('created_at', [$start, $end])->orderByDesc('created_at')->get();
        $credits = $transactions->whereIn('transaction_type', ['deposit', 'refund'])->sum('amount');
        $debits  = $transactions->whereIn('transaction_type', ['payment', 'adjustment'])->sum('amount');
        $summary = ['total_credits' => $credits, 'total_debits' => $debits,
            'net_balance' => $credits - $debits, 'transactions' => $transactions->count()];
        $trend = $transactions->groupBy(fn($t) => Carbon::parse($t->created_at)->format('Y-m-d'))
            ->map(fn($g, $date) => ['date' => $date,
                'credits' => $g->whereIn('transaction_type', ['deposit', 'refund'])->sum('amount'),
                'debits'  => $g->whereIn('transaction_type', ['payment', 'adjustment'])->sum('amount')])->values();
        $rows = $transactions->take(50)->map(fn($t) => ['date' => Carbon::parse($t->created_at)->format('Y-m-d H:i'),
            'type' => in_array($t->transaction_type, ['deposit', 'refund']) ? 'credit' : 'debit',
            'amount' => $t->amount, 'description' => $t->description ?? '-',
            'reference' => $t->transaction_reference ?? '-'])->values();
        return response()->json(compact('summary', 'trend', 'rows'));
    }

    public function stockReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $lowStockThreshold = (int) $request->get('threshold', 10);
        $filter = $request->get('filter', 'all');
        $query = ProductVariant::whereHas('product', fn($q) => $q->where('seller_id', $seller->id))
            ->with(['product:id,title,seller_id']);
        if ($filter === 'low')  { $query->where('stock', '>', 0)->where('stock', '<=', $lowStockThreshold); }
        elseif ($filter === 'out') { $query->where('stock', 0); }
        $variants = $query->get()->map(fn($v) => ['product_id' => $v->product_id,
            'product_name' => $v->product?->title, 'variant' => $v->title ?? 'Default', 'sku' => $v->sku,
            'stock' => $v->stock, 'status' => $v->stock === 0 ? 'out_of_stock' : ($v->stock <= $lowStockThreshold ? 'low_stock' : 'in_stock')]);
        $summary = ['total_variants' => $variants->count(), 'in_stock' => $variants->where('status', 'in_stock')->count(),
            'low_stock' => $variants->where('status', 'low_stock')->count(), 'out_of_stock' => $variants->where('status', 'out_of_stock')->count()];
        return response()->json(compact('summary', 'variants'));
    }

    public function inactiveCustomersData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        $days = (int) $request->get('days', 60);
        $cutoff = Carbon::now()->subDays($days);
        $allCustomerOrders = SellerOrder::where('seller_id', $seller->id)->with('order.user')->get()
            ->groupBy(fn($so) => $so->order?->user_id);
        $inactive = $allCustomerOrders->filter(fn($orders) =>
            ($lastOrder = $orders->max('created_at')) && Carbon::parse($lastOrder)->lt($cutoff)
        )->map(function ($orders) {
            $user = $orders->first()?->order?->user;
            $lastOrder = $orders->max('created_at');
            return ['name' => $user?->name ?? 'Guest', 'email' => $user?->email ?? '-',
                'phone' => $user?->phone ?? '-', 'total_orders' => $orders->count(),
                'total_spent' => $orders->sum('total_price'),
                'last_order' => Carbon::parse($lastOrder)->format('Y-m-d'),
                'days_inactive' => Carbon::parse($lastOrder)->diffInDays(now())];
        })->sortByDesc('days_inactive')->values();
        return response()->json(['summary' => ['total_inactive' => $inactive->count(),
            'avg_days' => $inactive->count() ? round($inactive->avg('days_inactive')) : 0,
            'total_lost_revenue' => $inactive->sum('total_spent'), 'threshold_days' => $days],
            'inactive' => $inactive]);
    }

    public function couponReportData(Request $request): JsonResponse
    {
        $seller = $this->getSeller();
        [$start, $end] = $this->dateRange($request);
        $usages = DB::table('order_promo_line')->join('promo', 'promo.id', '=', 'order_promo_line.promo_id')
            ->join('orders', 'orders.id', '=', 'order_promo_line.order_id')
            ->join('seller_orders', 'seller_orders.order_id', '=', 'orders.id')
            ->where('seller_orders.seller_id', $seller->id)
            ->whereBetween('order_promo_line.created_at', [$start, $end])
            ->whereNull('order_promo_line.deleted_at')
            ->select('promo.code', 'promo.discount_type', 'promo.discount_amount as discount_value',
                DB::raw('COUNT(order_promo_line.id) as usage_count'),
                DB::raw('SUM(order_promo_line.discount_amount) as total_discount'))
            ->groupBy('promo.id', 'promo.code', 'promo.discount_type', 'promo.discount_amount')
            ->orderByDesc('usage_count')->get();
        $summary = ['total_coupons_used' => $usages->sum('usage_count'), 'total_discount' => $usages->sum('total_discount'),
            'unique_coupons' => $usages->count(), 'top_coupon' => $usages->first()?->code ?? '-'];
        $trend = DB::table('order_promo_line')->join('orders', 'orders.id', '=', 'order_promo_line.order_id')
            ->join('seller_orders', 'seller_orders.order_id', '=', 'orders.id')
            ->where('seller_orders.seller_id', $seller->id)->whereBetween('order_promo_line.created_at', [$start, $end])
            ->whereNull('order_promo_line.deleted_at')
            ->selectRaw('DATE(order_promo_line.created_at) as date, COUNT(*) as count, SUM(order_promo_line.discount_amount) as discount')
            ->groupBy('date')->orderBy('date')->get();
        return response()->json(compact('summary', 'usages', 'trend'));
    }
}