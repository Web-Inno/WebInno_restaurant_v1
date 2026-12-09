<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $resource = 'tables';
        $title = 'Table';
        $columns = ['name' => 'Name', 'capacity' => 'Capacity', 'status' => 'Status', 'qr_code_path' => 'QR code'];
        $fields = $this->formFields();
        $records = Table::withCount('orders')->latest()->paginate(15);

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return $this->resourceForm(null);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:tables,name'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:available,occupied,reserved'],
        ]);
        $table = Table::create($data);

        $this->generateQrForTable($table);

        if ($request->routeIs('admin.tables.store')) {
            return redirect()->route('admin.tables')->with('success', 'Table created successfully.');
        }

        return response()->json($table->refresh(), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Table $table)
    {
        return response()->json($table->load('orders'));
    }

    public function qr(Table $table)
    {
        abort_unless($table->qr_code_path && Storage::disk('public')->exists($table->qr_code_path), 404);

        return Storage::disk('public')->download(
            $table->qr_code_path,
            "table-{$table->name}-qr.png",
            ['Content-Type' => 'image/png'],
        );
    }

    public function generateQr(int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $this->generateQrForTable($table);

        return redirect()->route('admin.tables')->with('success', "QR code generated for Table {$table->name}.");
    }

    public function printQr(int $id): View
    {
        $table = Table::findOrFail($id);
        if (! $table->qr_code_path || ! Storage::disk('public')->exists($table->qr_code_path)) {
            $this->generateQrForTable($table);
            $table->refresh();
        }

        return view('admin.tables.print-qr', compact('table'));
    }

    private function generateQrForTable(Table $table): void
    {
        $qrCode = new QrCode(data: $table->menu_url, size: 500, margin: 16);
        $png = (new PngWriter)->write($qrCode)->getString();
        $path = "qr-codes/table-{$table->public_token}.png";
        Storage::disk('public')->put($path, $png);

        $table->forceFill([
            'qr_code_path' => $path,
            'qr_code_url' => route('tables.qr', $table->public_token),
        ])->save();
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        return $this->resourceForm(Table::findOrFail($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:tables,name,'.$table->id],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:available,occupied,reserved'],
        ]);
        $table->update($data);

        return redirect()->route('admin.tables')->with('success', 'Table updated successfully.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:available,occupied,reserved'],
        ]);
        $table->update(['status' => $data['status']]);

        return redirect()->route('admin.tables')->with('success', "Table {$table->name} is now {$data['status']}.");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $table = Table::findOrFail($id);
        if ($table->qr_code_path) {
            Storage::disk('public')->delete($table->qr_code_path);
        }

        $table->delete();

        return redirect()->route('admin.tables')->with('success', 'Table deleted successfully.');
    }

    private function resourceForm(?Table $record): View
    {
        $resource = 'tables';
        $title = 'Table';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
            'capacity' => ['label' => 'Capacity', 'type' => 'number', 'required' => true, 'min' => '1'],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['available' => 'Available', 'occupied' => 'Occupied', 'reserved' => 'Reserved']],
        ];
    }
}
