<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json(\App\Models\Table::withCount('orders')->latest()->paginate(15));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return response()->json(['message' => 'Use POST /tables to create a table.']);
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
        $table = \App\Models\Table::create($data);

        $qrCode = new QrCode(data: $table->menu_url, size: 500, margin: 16);
        $png = (new PngWriter())->write($qrCode)->getString();
        $path = "qr-codes/table-{$table->public_token}.png";
        Storage::disk('public')->put($path, $png);

        $table->forceFill([
            'qr_code_path' => $path,
            'qr_code_url' => route('tables.qr', $table->public_token),
        ])->save();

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

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Table $table)
    {
        return response()->json($table);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Table $table)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', 'unique:tables,name,'.$table->id],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:available,occupied,reserved'],
        ]);
        $table->update($data);
        return response()->json($table);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Table $table)
    {
        if ($table->qr_code_path) {
            Storage::disk('public')->delete($table->qr_code_path);
        }

        $table->delete();
        return response()->noContent();
    }
}
