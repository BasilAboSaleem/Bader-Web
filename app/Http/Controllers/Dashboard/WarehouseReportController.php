<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WarehouseItem;
use App\Support\WarehouseReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'item' => ['nullable', 'integer', Rule::exists('warehouse_items', 'id')],
        ], [], [
            'from' => __('warehouse.report_from'),
            'to' => __('warehouse.report_to'),
            'item' => __('warehouse.field.item'),
        ]);

        $from = isset($validated['from'])
            ? CarbonImmutable::parse($validated['from'])
            : CarbonImmutable::now()->startOfMonth();
        $to = isset($validated['to'])
            ? CarbonImmutable::parse($validated['to'])
            : CarbonImmutable::now();
        $item = isset($validated['item'])
            ? WarehouseItem::query()->find($validated['item'])
            : null;

        return view('dashboard.warehouse-reports.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'items' => WarehouseItem::query()->orderBy('name')->get(),
            'selectedItem' => $item,
            'receipts' => WarehouseReport::receipts($from, $to),
            'issues' => WarehouseReport::issues($from, $to),
            'reversals' => WarehouseReport::reversals($from, $to),
            'balances' => WarehouseReport::balances(),
            'ledger' => $item === null ? null : WarehouseReport::ledger($item),
        ]);
    }
}
