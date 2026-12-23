<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CafeTable;
use App\Models\ShopSetting;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index(QrCodeService $qrService)
    {
        $tables = CafeTable::withCount('orders')
            ->orderByDesc('is_general_shop')
            ->orderBy('table_number')
            ->get()
            ->map(function (CafeTable $table) use ($qrService) {
                $url = route('customer.qr', $table->qr_token);
                $table->setAttribute('qr_url', $url);
                $table->setAttribute('qr_svg_uri', $qrService->toSvgDataUri($url));

                return $table;
            });

        return view('admin.tables.index', compact('tables'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'table_number' => ['required', 'string', 'max:30', 'unique:cafe_tables,table_number'],
            'is_general_shop' => ['nullable', 'boolean'],
        ]);

        $tableNumber = strtoupper(trim($validated['table_number']));
        $table = CafeTable::create([
            'name' => trim($validated['name']),
            'table_number' => $tableNumber,
            'qr_token' => Str::slug($tableNumber) . '-' . Str::random(16),
            'is_general_shop' => $request->boolean('is_general_shop'),
            'is_active' => true,
        ]);

        ActivityLog::record('table.created', $table, ['table_number' => $table->table_number]);

        return back()->with('success', "Table \"{$table->name}\" created with QR code.");
    }

    public function update(Request $request, CafeTable $table)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'table_number' => ['required', 'string', 'max:30', Rule::unique('cafe_tables', 'table_number')->ignore($table->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $table->update([
            'name' => trim($validated['name']),
            'table_number' => strtoupper(trim($validated['table_number'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('table.updated', $table, ['table_number' => $table->table_number]);

        return back()->with('success', "Table \"{$table->name}\" updated.");
    }

    public function regenerateQr(CafeTable $table)
    {
        $table->update([
            'qr_token' => Str::slug($table->table_number) . '-' . Str::random(16),
        ]);
        ActivityLog::record('table.qr_regenerated', $table);

        return back()->with('success', "QR code regenerated for {$table->name}. Previous printed QR codes are now invalid.");
    }

    public function downloadQr(CafeTable $table, QrCodeService $qrService)
    {
        $url = route('customer.qr', $table->qr_token);
        $svg = $qrService->toRawSvg($url);
        $filename = 'qr-' . Str::slug($table->table_number) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function printQr(CafeTable $table, QrCodeService $qrService)
    {
        $url = route('customer.qr', $table->qr_token);

        return view('admin.tables.print', [
            'table' => $table,
            'qrUrl' => $url,
            'qrSvgUri' => $qrService->toSvgDataUri($url),
            'shopName' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
        ]);
    }
}
