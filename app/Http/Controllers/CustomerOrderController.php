<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $customer = $request->user();
        abort_unless($customer->role === 'customer', 403);

        $orders = Order::query()
            ->where('user_id', $customer->id)
            ->with('items')
            ->latest('id')
            ->get();

        return view('orders.index', compact('orders'));
    }
}
