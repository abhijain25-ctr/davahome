<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerApiController extends Controller
{
    protected OnlineOrderService $onlineOrderService;

    public function __construct(OnlineOrderService $onlineOrderService)
    {
        $this->onlineOrderService = $onlineOrderService;
    }

    /**
     * Product Catalogue API
     */
    public function catalogue(Request $request)
    {
        $query = Product::where('is_online_visible', true)->where('status', 'Active');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Product Detail API
     */
    public function productDetail($id)
    {
        $product = Product::where('is_online_visible', true)->findOrFail($id);

        return response()->json([
            'success' => true,
            'product' => $product,
        ]);
    }

    /**
     * Get Customer Cart API
     */
    public function cart(Request $request)
    {
        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? '9829099999'],
            ['name' => $user->name ?? 'API Customer', 'city' => 'Udaipur', 'state' => 'Rajasthan']
        );

        $summary = $this->onlineOrderService->getCartSummary($customer);

        return response()->json([
            'success' => true,
            'cart' => $summary,
        ]);
    }

    /**
     * Add to Cart API
     */
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? '9829099999'],
            ['name' => $user->name ?? 'API Customer', 'city' => 'Udaipur', 'state' => 'Rajasthan']
        );

        $product = Product::findOrFail($request->product_id);

        try {
            $item = $this->onlineOrderService->addToCart($customer, $product, intval($request->quantity));

            return response()->json([
                'success' => true,
                'message' => "Item added to cart.",
                'cart_item' => $item,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Checkout / Order Placement API
     */
    public function placeOrder(Request $request)
    {
        $request->validate([
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address_line' => 'required|string',
            'city' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'fulfillment_type' => 'required|string|in:PICKUP,HOME_DELIVERY,SCHEDULED',
            'payment_mode' => 'required|string|in:COD,ONLINE',
        ]);

        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? $request->phone],
            ['name' => $request->recipient_name, 'city' => $request->city, 'state' => 'Rajasthan']
        );

        try {
            $order = $this->onlineOrderService->createOnlineOrder($customer, $request->all());

            return response()->json([
                'success' => true,
                'message' => "Order {$order->order_number} placed successfully.",
                'order' => $order,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Order History API
     */
    public function orders(Request $request)
    {
        $user = Auth::user();
        $customer = Customer::where('phone', $user->phone ?? '9829099999')->first();

        $orders = $customer
            ? OnlineOrder::with('items.product')->where('customer_id', $customer->id)->orderBy('created_at', 'desc')->get()
            : [];

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    /**
     * Order Detail API
     */
    public function showOrder($id)
    {
        $user = Auth::user();
        $order = OnlineOrder::with(['items.product', 'prescriptionUploads', 'outlet'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }
}
