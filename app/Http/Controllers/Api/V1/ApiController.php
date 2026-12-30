<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DelhiveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Centralized REST API v1 (Laravel Sanctum) — ready for future Flutter Android/iOS applications!
 */
class ApiController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 401);
        }
        $token = $user->createToken('flutter-app')->plainTextToken;
        return response()->json(['success' => true, 'token' => $token, 'user' => $user]);
    }

    public function categories()
    {
        return response()->json(['success' => true, 'data' => Category::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function banners()
    {
        return response()->json(['success' => true, 'data' => Banner::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function products(Request $request)
    {
        $products = Product::with(['category', 'images', 'variants'])
            ->where('is_active', true)
            ->when($request->category, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->category)))
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%")->orWhere('sku', 'like', "%{$request->search}%"))
            ->orderBy('sort_order')
            ->paginate(24);
        return response()->json(['success' => true, 'data' => $products]);
    }

    public function productDetail(string $slug)
    {
        $product = Product::with(['category', 'images', 'variants', 'reviews'])->where('slug', $slug)->firstOrFail();
        return response()->json(['success' => true, 'data' => $product]);
    }

    public function myOrders(Request $request)
    {
        $orders = Order::with(['items', 'statusHistory'])->where('user_id', $request->user()->id)->latest()->get();
        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function delhiveryWebhook(Request $request, DelhiveryService $delhivery)
    {
        return response()->json($delhivery->handleWebhook($request->all()));
    }

    public function checkPincode(string $pincode, DelhiveryService $delhivery)
    {
        return response()->json(['success' => true, 'data' => $delhivery->checkServiceability($pincode)]);
    }
}
