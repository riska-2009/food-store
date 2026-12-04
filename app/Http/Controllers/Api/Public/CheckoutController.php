<?php

namespace App\Http\Controllers\Api\Public;

use Midtrans\Snap;
use Midtrans\Config;
use App\Models\Cart;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;

class CheckoutController extends Controller implements HasMiddleware
{
    public array $response = [];

    /**
     * Middleware
     */
    public static function middleware(): array
    {
        return [
            'auth:api'
        ];
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        // Midtrans configuration
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * Store checkout
     */
    public function store(Request $request)
    {
        $user = auth()->guard('api')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $request->validate([
            'province_name' => 'required',
            'city_name' => 'required',
            'district_name' => 'required',
            'subdistrict_name' => 'nullable',
            'zip_code' => 'nullable',
            'full_address' => 'required',
            'weight' => 'required|numeric|min:1',
            'total' => 'required|numeric|min:1',
            'shipping_courier' => 'required',
            'shipping_service' => 'required',
            'shipping_cost' => 'required|numeric|min:0',
        ]);

        try {

            DB::transaction(function () use ($request, $user) {

                // Create invoice
                $invoice = 'INV-' . mt_rand(1000, 9999);

                // Get customer cart
                $carts = Cart::with('product')
                    ->where('customer_id', $user->id)
                    ->get();

                if ($carts->isEmpty()) {
                    throw new \Exception('Keranjang belanja masih kosong.');
                }

                // Create transaction
                $transaction = Transaction::create([
                    'customer_id' => $user->id,
                    'invoice' => $invoice,
                    'province_name' => $request->province_name,
                    'city_name' => $request->city_name,
                    'district_name' => $request->district_name,
                    'subdistrict_name' => $request->subdistrict_name,
                    'zip_code' => $request->zip_code,
                    'full_address' => $request->full_address,
                    'weight' => $request->weight,
                    'total' => $request->total,
                    'status' => 'PENDING',
                ]);

                // Create shipping
                $transaction->shipping()->create([
                    'shipping_courier' => $request->shipping_courier,
                    'shipping_service' => $request->shipping_service,
                    'shipping_cost' => $request->shipping_cost,
                ]);

                // Prepare item details
                $item_details = [];

                foreach ($carts as $cart) {

                    $price = $cart->product->price * $cart->qty;

                    $transaction->transactionDetails()->create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $cart->product->id,
                        'qty' => $cart->qty,
                        'price' => $price,
                    ]);

                    $item_details[] = [
                        'id' => $cart->product->id,
                        'price' => (int) $cart->product->price,
                        'quantity' => (int) $cart->qty,
                        'name' => $cart->product->title,
                    ];
                }

                // Shipping cost
                $item_details[] = [
                    'id' => 'SHIPPING',
                    'price' => (int) $request->shipping_cost,
                    'quantity' => 1,
                    'name' => 'Shipping Cost',
                ];

                // Midtrans payload
                $payload = [
                    'transaction_details' => [
                        'order_id' => $transaction->invoice,
                        'gross_amount' => (int) $transaction->total,
                    ],

                    'customer_details' => [
                        'first_name' => $user->name,
                        'email' => $user->email,
                        'shipping_address' => $transaction->full_address,
                    ],

                    'item_details' => $item_details,
                ];

                // Generate Snap Token
                $snapToken = Snap::getSnapToken($payload);

                // Save Snap Token
                $transaction->snap_token = $snapToken;
                $transaction->save();

                // Delete cart after successful checkout
                Cart::where('customer_id', $user->id)->delete();

                $this->response['snap_token'] = $snapToken;
            });

            return response()->json([
                'success' => true,
                'message' => 'Checkout berhasil!',
                'data' => $this->response,
            ]);

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}