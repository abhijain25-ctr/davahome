<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryAddress;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StorefrontController extends Controller
{
    protected OnlineOrderService $onlineOrderService;

    public function __construct(OnlineOrderService $onlineOrderService)
    {
        $this->onlineOrderService = $onlineOrderService;
    }

    /**
     * Customer Storefront Home / Catalogue
     */
    public function shop(Request $request)
    {
        $query = Product::where('is_online_visible', true)
            ->whereIn('status', ['Active', 'active'])
            ->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('composition', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            if ($request->category === 'rx') {
                $query->where('is_prescription_required', true);
            } elseif ($request->category === 'otc') {
                $query->where('is_prescription_required', false);
            }
        }

        $products = $query->paginate(24);

        return view('storefront.shop', compact('products'));
    }

    /**
     * Product Detail Page
     */
    public function productDetail($id)
    {
        $product = Product::with('batches')->where('is_online_visible', true)->findOrFail($id);

        return view('storefront.product', compact('product'));
    }

    /**
     * View Customer Cart
     */
    public function cart(Request $request)
    {
        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? '9829099999'],
            ['name' => $user->name ?? 'Online Customer', 'city' => 'Udaipur', 'state' => 'Rajasthan']
        );

        $cart = $this->onlineOrderService->getCartSummary($customer);

        return view('storefront.cart', compact('cart', 'customer'));
    }

    /**
     * Add item to Cart via Form / AJAX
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
            ['name' => $user->name ?? 'Online Customer', 'city' => 'Udaipur', 'state' => 'Rajasthan']
        );

        $product = Product::findOrFail($request->product_id);

        try {
            $this->onlineOrderService->addToCart($customer, $product, intval($request->quantity));

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => "{$product->name} added to cart."]);
            }

            return back()->with('success', "{$product->name} added to cart.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Checkout Page
     */
    public function checkout(Request $request)
    {
        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? '9829099999'],
            ['name' => $user->name ?? 'Online Customer', 'city' => 'Udaipur', 'state' => 'Rajasthan']
        );

        $cart = $this->onlineOrderService->getCartSummary($customer);
        if (empty($cart['items'])) {
            return redirect()->route('storefront.shop')->with('error', 'Your cart is empty.');
        }

        $addresses = DeliveryAddress::where('customer_id', $customer->id)->get();

        return view('storefront.checkout', compact('cart', 'customer', 'addresses'));
    }

    /**
     * Submit Online Order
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
            'prescription_file' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
        ]);

        $user = Auth::user();
        $customer = Customer::firstOrCreate(
            ['phone' => $user->phone ?? $request->phone],
            ['name' => $request->recipient_name, 'city' => $request->city, 'state' => 'Rajasthan']
        );

        $data = $request->all();

        if ($request->hasFile('prescription_file')) {
            $path = $request->file('prescription_file')->store('prescriptions', 'public');
            $data['prescription_path'] = $path;
        }

        try {
            $order = $this->onlineOrderService->createOnlineOrder($customer, $data);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Order {$order->order_number} placed successfully!",
                    'order' => $order,
                ]);
            }

            return redirect()->route('storefront.orders.show', $order->id)->with('success', "Order {$order->order_number} placed successfully!");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Customer Orders History
     */
    public function orders(Request $request)
    {
        $user = Auth::user();
        $customer = Customer::where('phone', $user->phone ?? '9829099999')->first();

        $orders = $customer
            ? OnlineOrder::with('items.product')->where('customer_id', $customer->id)->orderBy('created_at', 'desc')->paginate(15)
            : collect([]);

        return view('storefront.orders', compact('orders'));
    }

    /**
     * Customer Order Detail
     */
    public function showOrder($id)
    {
        $user = Auth::user();
        $order = OnlineOrder::with(['items.product', 'prescriptionUploads', 'outlet'])->findOrFail($id);

        return view('storefront.show_order', compact('order'));
    }
}
