<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request)
    {
        $creds = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($creds, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->intended(route('account'));
        }
        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6',
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'CUSTOMER',
            'is_active' => true,
        ]);
        Auth::login($user);
        return redirect()->route('account')->with('success', 'Welcome to MIRAKI JEWELS!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function account(Request $request)
    {
        $user = Auth::user();
        $phoneDigits = substr(preg_replace('/\D/', '', (string) $user->phone), -10);
        $orders = Order::with(['items', 'statusHistory'])
            ->where(function ($q) use ($user, $phoneDigits) {
                $q->where('user_id', $user->id)
                    ->orWhere('customer_email', $user->email);
                if (strlen($phoneDigits) === 10) {
                    $q->orWhere('customer_phone', 'like', '%' . $phoneDigits);
                }
            })
            ->latest()
            ->get();

        $addresses = $user->addresses;
        $tab = in_array($request->query('tab'), ['orders', 'profile', 'addresses'], true)
            ? $request->query('tab')
            : 'orders';

        return view('storefront.account', compact('user', 'orders', 'addresses', 'tab'));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
        ]);
        Auth::user()->update($data);
        return back()->with('success', 'Profile updated successfully!');
    }

    public function storeAddress(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:40',
            'full_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'line1' => 'required|string|max:255',
            'landmark' => 'nullable|string|max:120',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'is_default' => 'nullable|boolean',
        ]);
        $user = Auth::user();
        $isDefault = $user->addresses()->count() === 0 || $request->boolean('is_default');
        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }
        $user->addresses()->create(array_merge($data, ['is_default' => $isDefault]));
        return redirect()->route('account', ['tab' => 'addresses'])->with('success', 'Shipping address saved!');
    }

    public function setDefaultAddress(Address $address)
    {
        abort_if($address->user_id !== Auth::id(), 403);
        Auth::user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
        return redirect()->route('account', ['tab' => 'addresses'])->with('success', 'Primary address updated!');
    }

    public function deleteAddress(Address $address)
    {
        abort_if($address->user_id !== Auth::id(), 403);
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault && ($next = Auth::user()->addresses()->first())) {
            $next->update(['is_default' => true]);
        }
        return redirect()->route('account', ['tab' => 'addresses'])->with('success', 'Address removed.');
    }
}
