<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\OfferRule;
use App\Models\OfferUsage;
use App\Models\Outlet;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OfferController extends Controller
{
    /**
     * Display Offers Management Page.
     */
    public function index(Request $request)
    {
        $now = Carbon::now('Asia/Kolkata');

        // Summary Cards Real DB Calculations
        $totalOffers = Offer::count();
        
        $activeOffers = Offer::where('status', 'ACTIVE')
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->count();

        $scheduledOffers = Offer::where('start_at', '>', $now)
            ->whereNotIn('status', ['CANCELLED', 'PAUSED'])
            ->count();

        $expiredOffers = Offer::where('end_at', '<', $now)
            ->orWhere('status', 'EXPIRED')
            ->count();

        $query = Offer::with(['outlet', 'outlets', 'rules.freeProduct.batches', 'freeProduct.batches'])->latest();

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where('name', 'like', "%{$search}%");
        }

        // Status Filter
        if ($request->filled('status') && $request->input('status') !== 'All') {
            $status = $request->input('status');
            if ($status === 'ACTIVE') {
                $query->where('status', 'ACTIVE')->where('start_at', '<=', $now)->where('end_at', '>=', $now);
            } elseif ($status === 'SCHEDULED') {
                $query->where('start_at', '>', $now);
            } elseif ($status === 'EXPIRED') {
                $query->where('end_at', '<', $now);
            } else {
                $query->where('status', $status);
            }
        }

        // Type Filter
        if ($request->filled('offer_type') && $request->input('offer_type') !== 'All') {
            $query->where('offer_type', $request->input('offer_type'));
        }

        // Outlet Filter
        if ($request->filled('outlet_id') && $request->input('outlet_id') !== 'All') {
            $outId = (int)$request->input('outlet_id');
            $query->where(function($q) use ($outId) {
                $q->where('outlet_id', $outId)
                  ->orWhereHas('outlets', fn($o) => $o->where('outlets.id', $outId));
            });
        }

        $offers = $query->get();
        $outlets = Outlet::all();
        $products = Product::where('status', 'active')->limit(50)->get();

        return view('admin.offers.index', compact(
            'offers', 'outlets', 'products', 'totalOffers', 'activeOffers',
            'scheduledOffers', 'expiredOffers'
        ));
    }

    /**
     * Store New Offer with Multi-Rule Support & Single Outlet Association.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'offer_type' => 'required|string|max:100',
            'outlet_id' => 'required|exists:outlets,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after_or_equal:start_at',
        ]);

        return DB::transaction(function () use ($request) {
            $offerType = $request->input('offer_type', 'FREE_PRODUCT_BILL_VALUE');
            $outletId = (int) $request->input('outlet_id');

            // Default values
            $minBill = (float) $request->input('minimum_bill_value', 0);
            $freeProductId = $request->input('free_product_id');
            $freeQty = (int) $request->input('free_quantity', 1);

            $rulesInput = $request->input('rules', []);

            // If multi-rules provided for FREE_PRODUCT_BILL_VALUE
            if (in_array($offerType, ['FREE_PRODUCT', 'FREE_PRODUCT_BILL_VALUE']) && !empty($rulesInput)) {
                $firstRule = reset($rulesInput);
                $minBill = (float) ($firstRule['minimum_bill_value'] ?? $minBill);
                $freeProductId = $firstRule['free_product_id'] ?? $freeProductId;
                $freeQty = (int) ($firstRule['free_quantity'] ?? 1);
            }

            $offer = Offer::create([
                'name' => trim($request->name),
                'description' => trim($request->description),
                'offer_type' => $offerType,
                'status' => $request->input('status', 'ACTIVE'),
                'outlet_id' => $outletId,
                'minimum_bill_value' => $minBill,
                'maximum_discount' => $request->input('maximum_discount'),
                'discount_percent' => $request->input('discount_percent'),
                'discount_amount' => $request->input('discount_amount'),
                'apply_on' => $request->input('apply_on', 'BASE_PRICE'),
                'buy_quantity' => $request->input('buy_quantity'),
                'buy_product_id' => $request->input('buy_product_id'),
                'free_product_id' => $freeProductId,
                'free_quantity' => $freeQty,
                'allow_stacking' => $request->boolean('allow_stacking', false),
                'start_at' => Carbon::parse($request->start_at),
                'end_at' => Carbon::parse($request->end_at)->endOfDay(),
                'created_by' => Auth::id(),
            ]);

            // Sync single outlet to offer_outlets for backward compatibility
            $offer->outlets()->sync([$outletId]);

            // Save Multi-Rules
            if (in_array($offerType, ['FREE_PRODUCT', 'FREE_PRODUCT_BILL_VALUE']) && !empty($rulesInput)) {
                foreach ($rulesInput as $r) {
                    if (!empty($r['free_product_id']) && isset($r['minimum_bill_value'])) {
                        OfferRule::create([
                            'offer_id' => $offer->id,
                            'minimum_bill_value' => (float)$r['minimum_bill_value'],
                            'free_product_id' => (int)$r['free_product_id'],
                            'free_quantity' => (int)($r['free_quantity'] ?? 1),
                        ]);
                    }
                }
            }

            $msg = "Offer '{$offer->name}' created successfully for Outlet ID #{$outletId}!";
            return redirect()->route('admin.offers.index')->with('success', $msg);
        });
    }

    /**
     * Duplicate Offer for another Outlet.
     */
    public function duplicate(Request $request, $id)
    {
        $request->validate([
            'target_outlet_id' => 'required|exists:outlets,id',
        ]);

        $originalOffer = Offer::with('rules')->findOrFail($id);
        $targetOutlet = Outlet::findOrFail($request->input('target_outlet_id'));

        return DB::transaction(function () use ($originalOffer, $targetOutlet) {
            $newOffer = $originalOffer->replicate();
            $newOffer->name = $originalOffer->name . ' (' . $targetOutlet->store_code . ')';
            $newOffer->outlet_id = $targetOutlet->id;
            $newOffer->status = 'ACTIVE';
            $newOffer->created_by = Auth::id();
            $newOffer->save();

            $newOffer->outlets()->sync([$targetOutlet->id]);

            foreach ($originalOffer->rules as $rule) {
                OfferRule::create([
                    'offer_id' => $newOffer->id,
                    'minimum_bill_value' => $rule->minimum_bill_value,
                    'free_product_id' => $rule->free_product_id,
                    'free_quantity' => $rule->free_quantity,
                ]);
            }

            return redirect()->route('admin.offers.index')
                ->with('success', "Offer cloned for {$targetOutlet->store_name} ({$targetOutlet->store_code}) successfully!");
        });
    }

    /**
     * Toggle Active / Paused Status.
     */
    public function toggleStatus($id)
    {
        $offer = Offer::findOrFail($id);
        $offer->status = $offer->status === 'ACTIVE' ? 'PAUSED' : 'ACTIVE';
        $offer->save();

        return redirect()->route('admin.offers.index')
            ->with('success', "Offer '{$offer->name}' status updated to {$offer->status}.");
    }

    /**
     * Product Autocomplete API for Free Product Selector inside Rule Builder.
     */
    public function searchProductsJson(Request $request)
    {
        $search = trim($request->input('q', ''));
        $query = Product::with('batches')->where('status', 'active');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $products = $query->limit(25)->get()->map(function ($p) {
            $firstBatch = $p->batches->where('stock_qty', '>', 0)->first();
            $mrp = $firstBatch ? (float)$firstBatch->mrp : (float)($p->mrp ?? 0);
            if ($mrp <= 0) $mrp = (float)($p->mrp ?? 100);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'brand' => $p->brand_name ?? $p->brand ?? '',
                'composition' => $p->composition ?? $p->salt_composition ?? '',
                'pack_size' => $p->pack_size ?? '1x1 Unit',
                'mrp' => $mrp,
                'stock' => $p->saleableStock(),
            ];
        });

        return response()->json(['success' => true, 'products' => $products]);
    }

    /**
     * Export Offers to Excel CSV.
     */
    public function exportExcel()
    {
        $offers = Offer::with(['outlet', 'outlets', 'rules.freeProduct'])->latest()->get();
        $fileName = "DAVAHOME_Offers_Report_" . date('Y_m_d_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$fileName}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($offers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ["DAVAHOME MARKETING & OFFERS REPORT"]);
            fputcsv($file, ["Generated At:", date('d/m/Y H:i:s')]);
            fputcsv($file, []);
            fputcsv($file, ["ID", "OFFER NAME", "TYPE", "TARGET OUTLET", "RULES COUNT", "MIN BILL (₹)", "FREE PRODUCT", "START DATE", "END DATE", "STATUS"]);

            foreach ($offers as $o) {
                $outletStr = $o->outlet ? "{$o->outlet->store_name} ({$o->outlet->store_code})" : 'All Outlets';
                $rulesCount = $o->rules->count();
                $minBill = $rulesCount > 0 ? $o->rules->pluck('minimum_bill_value')->join(' / ') : $o->minimum_bill_value;
                $freeProd = $rulesCount > 0 ? $o->rules->map(fn($r) => $r->freeProduct ? $r->freeProduct->name : '')->join(' / ') : ($o->freeProduct ? $o->freeProduct->name : 'N/A');

                fputcsv($file, [
                    $o->id,
                    $o->name,
                    $o->offer_type,
                    $outletStr,
                    $rulesCount,
                    $minBill,
                    $freeProd,
                    $o->start_at ? $o->start_at->format('Y-m-d') : '',
                    $o->end_at ? $o->end_at->format('Y-m-d') : '',
                    $o->computed_status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
