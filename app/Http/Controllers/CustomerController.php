<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display customer list.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->with('loyalty')
            ->withCount('orders')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact(
            'customers',
            'search'
        ));
    }

    /**
     * Display customer details.
     */
    public function show(int $id): View
    {
        $customer = Customer::with([
            'loyalty',
            'coupons.promotion',
        ])->findOrFail($id);

        $orders = $customer->orders()
            ->latest()
            ->paginate(10);

        return view('admin.customers.show', compact(
            'customer',
            'orders'
        ));
    }
}
