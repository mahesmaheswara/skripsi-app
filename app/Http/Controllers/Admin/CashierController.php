<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashierController extends Controller
{
    /** Daftar order pending */
    public function index()
    {
        $pendingOrders = Order::pending()
            ->with('items')
            ->latest()
            ->get();

        return view('admin.cashier.index', compact('pendingOrders'));
    }

    /** Cari order by Order ID */
    public function search(Request $request)
    {
        $request->validate(['order_code' => 'required|string']);

        $order = Order::where('order_code', strtoupper($request->order_code))
            ->with('items')
            ->first();

        if (! $order) {
            return back()->withErrors(['order_code' => 'Order ID tidak ditemukan.']);
        }

        return view('admin.cashier.preview', compact('order'));
    }

    /** Konfirmasi order */
    public function confirm(Request $request, Order $order)
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        $success = $order->confirm($admin, $request->input('notes'));

        if (! $success) {
            return back()->withErrors(['status' => 'Order tidak bisa dikonfirmasi (status bukan pending).']);
        }

        return redirect()->route('admin.cashier.index')
            ->with('success', "Order {$order->order_code} berhasil dikonfirmasi.");
    }

    /** Batalkan order */
    public function cancel(Request $request, Order $order)
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        $order->cancel($admin, $request->input('reason'));

        return redirect()->route('admin.cashier.index')
            ->with('info', "Order {$order->order_code} dibatalkan.");
    }
}