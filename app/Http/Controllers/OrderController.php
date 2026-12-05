<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(Order::with(['table', 'items.menu'])->latest()->paginate(15));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return response()->json(['message' => 'Use POST /orders to create an order.']);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'table_id' => ['nullable', 'exists:tables,id'],
            'order_number' => ['required', 'string', 'max:255', 'unique:orders,order_number'],
            'status' => ['sometimes', 'in:pending,preparing,ready,completed,cancelled'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        return response()->json(Order::create($data), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        return response()->json($order->load(['table', 'items.menu']));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        return response()->json($order->load(['table', 'items.menu']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'table_id' => ['nullable', 'exists:tables,id'],
            'order_number' => ['sometimes', 'required', 'string', 'max:255', 'unique:orders,order_number,'.$order->id],
            'status' => ['sometimes', 'in:pending,preparing,ready,completed,cancelled'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $order->update($data);
        return response()->json($order);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        $order->delete();
        return response()->noContent();
    }
}
