<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function edit(int $id): View
    {
        return $this->resourceForm(Order::findOrFail($id));
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $orders = Order::with(['table', 'items.menu'])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('table', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $resource = 'orders';
        $title = 'Order';
        $columns = ['order_number' => 'Order number', 'table_id' => 'Table', 'status' => 'Status', 'subtotal' => 'Subtotal'];
        $fields = $this->formFields();
        $records = $orders;

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'table_token' => ['nullable', 'exists:tables,public_token'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);
        $table = null;
        if (! empty($data['table_token'])) {
            $table = Table::where('public_token', $data['table_token'])->firstOrFail();
            abort_unless(in_array($table->status, ['available', 'occupied'], true), 422, 'This table cannot accept orders right now.');
        }

        $order = DB::transaction(function () use ($data, $table) {
            $menus = Menu::query()
                ->whereIn('id', collect($data['items'])->pluck('menu_id'))
                ->where('is_available', true)
                ->get()
                ->keyBy('id');
            $selectedMenuIds = collect($data['items'])->pluck('menu_id')->unique();
            abort_if($selectedMenuIds->diff($menus->keys())->isNotEmpty(), 422, 'One or more selected menu items are unavailable.');

            $lineItems = collect($data['items'])->map(function (array $item) use ($menus) {
                $menu = $menus->get($item['menu_id']);

                return [
                    'menu_id' => $menu->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $menu->price,
                ];
            });
            $subtotal = $lineItems->sum(fn (array $item) => (float) $item['unit_price'] * $item['quantity']);
            $order = Order::create([
                'table_id' => $table?->id,
                'order_number' => 'ORD-'.Str::upper(Str::random(10)),
                'status' => 'pending',
                'subtotal' => $subtotal,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->items()->createMany($lineItems->all());

            return $order;
        });

        return response()->json($order->load('items.menu'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        //no current route for orderdetails
        return response()->json($order->load(['table', 'items.menu']));
    }

    public function status(Order $order)
    {
        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'table_name' => $order->table?->name,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $data = $request->validate([
            'table_id' => ['nullable', 'exists:tables,id'],
            'order_number' => ['sometimes', 'required', 'string', 'max:255', 'unique:orders,order_number,'.$order->id],
            'status' => ['sometimes', 'in:pending,in_progress,completed,cancelled'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $order->update($data);

        return redirect()->route('admin.orders')->with('success', 'Order updated successfully.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
        ]);
        $order->update(['status' => $data['status']]);

        return redirect()->route('admin.orders')->with('success', "Order {$order->order_number} marked as ".str_replace('_', ' ', $data['status']).'.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        Order::findOrFail($id)->delete();

        return redirect()->route('admin.orders')->with('success', 'Order deleted successfully.');
    }

    private function resourceForm(?Order $record): View
    {
        $resource = 'orders';
        $title = 'Order';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'table_id' => ['label' => 'Table', 'type' => 'select', 'options' => Table::query()->orderBy('name')->pluck('name', 'id')->all(), 'nullable' => true],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            'notes' => ['label' => 'Notes', 'type' => 'textarea'],
        ];
    }
}
