<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WarehouseReversalController extends Controller
{
    public function index(): View
    {
        return view('dashboard.warehouse-reversals.index', [
            'reversals' => WarehouseReversal::query()
                ->with(['item', 'receipt', 'issue'])
                ->latest('reversed_on')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function show(WarehouseReversal $warehouseReversal): View
    {
        $warehouseReversal->load(['item', 'receipt', 'issue']);

        return view('dashboard.warehouse-reversals.show', ['reversal' => $warehouseReversal]);
    }

    public function createForReceipt(WarehouseReceipt $warehouseReceipt): View
    {
        $warehouseReceipt->load('item');
        abort_if($warehouseReceipt->reversal()->exists(), 404);

        return view('dashboard.warehouse-reversals.form', [
            'item' => $warehouseReceipt->item,
            'quantity' => WarehouseReceipt::formatQuantity($warehouseReceipt->quantity),
            'unit' => $warehouseReceipt->item->unit,
            'movementLabel' => __('warehouse.receipt'),
            'movementNumber' => $warehouseReceipt->document_number,
            'movementDate' => $warehouseReceipt->received_on->toDateString(),
            'effect' => __('warehouse.reversal_deducts'),
            'backUrl' => route('dashboard.warehouse-receipts.show', $warehouseReceipt),
            'action' => route('dashboard.warehouse-receipts.reverse.store', $warehouseReceipt),
        ]);
    }

    public function storeForReceipt(Request $request, WarehouseReceipt $warehouseReceipt): RedirectResponse
    {
        $warehouseReceipt->load('item');
        $validated = $this->validated($request, $warehouseReceipt->received_on->toDateString());

        $reversal = DB::transaction(function () use ($validated, $warehouseReceipt): WarehouseReversal {
            $item = WarehouseItem::query()->whereKey($warehouseReceipt->warehouse_item_id)->lockForUpdate()->first();
            $receipt = WarehouseReceipt::query()->whereKey($warehouseReceipt->id)->lockForUpdate()->first();

            if ($item === null || $receipt === null || $receipt->reversal()->exists()) {
                throw ValidationException::withMessages([
                    'reason' => __('warehouse.already_reversed'),
                ]);
            }

            $quantity = round((float) $receipt->quantity, 3);

            if ($quantity > $item->freshOnHandAmount()) {
                throw ValidationException::withMessages([
                    'reason' => __('warehouse.reversal_exceeds', [
                        'available' => WarehouseReceipt::formatQuantity($item->freshOnHandAmount()),
                    ]),
                ]);
            }

            return $this->record($item, $receipt->id, null, $quantity, $validated);
        });

        return redirect()
            ->route('dashboard.warehouse-reversals.show', $reversal)
            ->with('status', __('warehouse.reversal_saved'));
    }

    public function createForIssue(WarehouseIssue $warehouseIssue): View
    {
        $warehouseIssue->load('item');
        abort_if($warehouseIssue->reversal()->exists(), 404);

        return view('dashboard.warehouse-reversals.form', [
            'item' => $warehouseIssue->item,
            'quantity' => WarehouseReceipt::formatQuantity($warehouseIssue->quantity),
            'unit' => $warehouseIssue->item->unit,
            'movementLabel' => __('warehouse.issue'),
            'movementNumber' => $warehouseIssue->issue_number,
            'movementDate' => $warehouseIssue->issued_on->toDateString(),
            'effect' => __('warehouse.reversal_restores'),
            'backUrl' => route('dashboard.warehouse-issues.show', $warehouseIssue),
            'action' => route('dashboard.warehouse-issues.reverse.store', $warehouseIssue),
        ]);
    }

    public function storeForIssue(Request $request, WarehouseIssue $warehouseIssue): RedirectResponse
    {
        $validated = $this->validated($request, $warehouseIssue->issued_on->toDateString());

        $reversal = DB::transaction(function () use ($validated, $warehouseIssue): WarehouseReversal {
            $item = WarehouseItem::query()->whereKey($warehouseIssue->warehouse_item_id)->lockForUpdate()->first();
            $issue = WarehouseIssue::query()->whereKey($warehouseIssue->id)->lockForUpdate()->first();

            if ($item === null || $issue === null || $issue->reversal()->exists()) {
                throw ValidationException::withMessages([
                    'reason' => __('warehouse.already_reversed'),
                ]);
            }

            return $this->record($item, null, $issue->id, round((float) $issue->quantity, 3), $validated);
        });

        return redirect()
            ->route('dashboard.warehouse-reversals.show', $reversal)
            ->with('status', __('warehouse.reversal_saved'));
    }

    /**
     * @return array{reversed_on: string, reason: string, reversed_by: string}
     */
    private function validated(Request $request, string $movementDate): array
    {
        return $request->validate([
            'reversed_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$movementDate],
            'reason' => ['required', 'string', 'max:2000'],
            'reversed_by' => ['required', 'string', 'max:255'],
        ], [], [
            'reversed_on' => __('warehouse.field.reversed_on'),
            'reason' => __('warehouse.field.reason'),
            'reversed_by' => __('warehouse.field.reversed_by'),
        ]);
    }

    /**
     * @param  array{reversed_on: string, reason: string, reversed_by: string}  $validated
     */
    private function record(WarehouseItem $item, ?int $receiptId, ?int $issueId, float $quantity, array $validated): WarehouseReversal
    {
        return WarehouseReversal::query()->create([
            'warehouse_item_id' => $item->id,
            'warehouse_receipt_id' => $receiptId,
            'warehouse_issue_id' => $issueId,
            'quantity' => $quantity,
            'reversed_on' => $validated['reversed_on'],
            'reason' => $validated['reason'],
            'reversed_by' => $validated['reversed_by'],
        ]);
    }
}
