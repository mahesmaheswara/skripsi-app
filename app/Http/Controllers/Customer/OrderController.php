<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Halaman menu utama — diakses via QR Code
     * URL: /order/{table_number}
     */
    public function menu(Request $request, string $tableNumber)
    {
        $categories = MenuCategory::active()
            ->with('availableMenus')
            ->get();

        return view('customer.menu', [
            'categories'  => $categories,
            'tableNumber' => $tableNumber,
            'cart'        => $this->getCart($request),
        ]);
    }

    /** Tambah item ke cart session */
    public function addToCart(Request $request)
    {
        $request->validate([
            'menu_id'  => 'required|exists:menus,id',
            'quantity' => 'required|integer|min:1|max:20',
        ]);

        $menu = Menu::available()->findOrFail($request->menu_id);
        $cart = $this->getCart($request);

        $key = 'menu_' . $menu->id;
        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $request->quantity;
        } else {
            $cart[$key] = [
                'menu_id'  => $menu->id,
                'name'     => $menu->name,
                'price'    => $menu->price,
                'quantity' => $request->quantity,
            ];
        }

        $request->session()->put('cart', $cart);

        return response()->json(['success' => true, 'cart_count' => count($cart)]);
    }

    /** Submit order — buat order + items di DB */
    public function submit(Request $request)
    {
        $request->validate([
            'table_number'  => 'required|string|max:10',
            'customer_name' => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:500',
        ]);

        $cart = $this->getCart($request);

        if (empty($cart)) {
            return back()->withErrors(['cart' => 'Keranjang belanja kosong.']);
        }

        // Buat order — order_code di-generate otomatis oleh model
        $order = Order::create([
            'session_id'    => $request->session()->getId(),
            'table_number'  => $request->table_number,
            'customer_name' => $request->customer_name,
            'notes'         => $request->notes,
            'order_type'    => 'qr',
            'status'        => Order::STATUS_PENDING,
        ]);

        // Buat order items (snapshot harga otomatis dari model boot)
        foreach ($cart as $item) {
            OrderItem::create([
                'order_id'  => $order->id,
                'menu_id'   => $item['menu_id'],
                'menu_name' => $item['name'],
                'unit_price' => $item['price'],
                'quantity'  => $item['quantity'],
            ]);
        }

        // Hitung total
        $order->recalculateTotals();

        // Catat log created
        $order->logs()->create([
            'action'                => 'created',
            'is_analytics_eligible' => false,
            'snapshot'              => $order->items->toArray(),
        ]);

        // Hapus cart dari session
        $request->session()->forget('cart');

        // Tampilkan Order ID ke pelanggan
        return view('customer.order-success', ['order' => $order]);
    }

    private function getCart(Request $request): array
    {
        return $request->session()->get('cart', []);
    }
}