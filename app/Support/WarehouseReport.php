<?php

namespace App\Support;

use App\Models\WarehouseIssue;
use App\Models\WarehouseItem;
use App\Models\WarehouseReceipt;
use App\Models\WarehouseReversal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Reads warehouse movements for a period. A reversal stays in the period of its own date,
 * so an earlier receipt or issue keeps the quantity it was recorded with.
 */
class WarehouseReport
{
    /**
     * @return Collection<int, WarehouseReceipt>
     */
    public static function receipts(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return WarehouseReceipt::query()
            ->with(['item', 'reversal'])
            ->whereDate('received_on', '>=', $from->toDateString())
            ->whereDate('received_on', '<=', $to->toDateString())
            ->orderBy('received_on')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, WarehouseIssue>
     */
    public static function issues(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return WarehouseIssue::query()
            ->with(['item', 'reversal'])
            ->whereDate('issued_on', '>=', $from->toDateString())
            ->whereDate('issued_on', '<=', $to->toDateString())
            ->orderBy('issued_on')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, WarehouseReversal>
     */
    public static function reversals(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return WarehouseReversal::query()
            ->with(['item', 'receipt', 'issue'])
            ->whereDate('reversed_on', '>=', $from->toDateString())
            ->whereDate('reversed_on', '<=', $to->toDateString())
            ->orderBy('reversed_on')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, WarehouseItem>
     */
    public static function balances(): Collection
    {
        return WarehouseItem::query()->withOnHand()->orderBy('name')->get();
    }

    /**
     * Every movement of one item, from the first receipt through the latest correction.
     *
     * @return Collection<int, array{date: string, kind: string, number: string, href: string, in: string, out: string, balance: string}>
     */
    public static function ledger(WarehouseItem $item): Collection
    {
        $lines = collect();

        foreach ($item->receipts()->with('item')->orderBy('id')->get() as $receipt) {
            $lines->push([
                'date' => $receipt->received_on->toDateString(),
                'recorded_at' => $receipt->created_at?->toDateTimeString() ?? '',
                'id' => $receipt->id,
                'kind' => 'receipt',
                'number' => (string) $receipt->document_number,
                'href' => route('dashboard.warehouse-receipts.show', $receipt),
                'signed' => (float) $receipt->quantity,
            ]);
        }

        foreach ($item->issues()->orderBy('id')->get() as $issue) {
            $lines->push([
                'date' => $issue->issued_on->toDateString(),
                'recorded_at' => $issue->created_at?->toDateTimeString() ?? '',
                'id' => $issue->id,
                'kind' => 'issue',
                'number' => (string) $issue->issue_number,
                'href' => route('dashboard.warehouse-issues.show', $issue),
                'signed' => -1 * (float) $issue->quantity,
            ]);
        }

        foreach ($item->receiptReversals()->with('receipt')->orderBy('id')->get() as $reversal) {
            $lines->push([
                'date' => $reversal->reversed_on->toDateString(),
                'recorded_at' => $reversal->created_at?->toDateTimeString() ?? '',
                'id' => $reversal->id,
                'kind' => 'receipt_reversal',
                'number' => (string) $reversal->reversal_number,
                'href' => route('dashboard.warehouse-reversals.show', $reversal),
                'signed' => -1 * (float) $reversal->quantity,
            ]);
        }

        foreach ($item->issueReversals()->orderBy('id')->get() as $reversal) {
            $lines->push([
                'date' => $reversal->reversed_on->toDateString(),
                'recorded_at' => $reversal->created_at?->toDateTimeString() ?? '',
                'id' => $reversal->id,
                'kind' => 'issue_reversal',
                'number' => (string) $reversal->reversal_number,
                'href' => route('dashboard.warehouse-reversals.show', $reversal),
                'signed' => (float) $reversal->quantity,
            ]);
        }

        $balance = 0.0;

        return $lines
            ->sortBy([
                ['date', 'asc'],
                ['recorded_at', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->map(function (array $line) use (&$balance): array {
                $balance = round($balance + $line['signed'], 3);
                $in = $line['signed'] > 0 ? WarehouseReceipt::formatQuantity($line['signed']) : '';
                $out = $line['signed'] < 0 ? WarehouseReceipt::formatQuantity(abs($line['signed'])) : '';

                return [
                    'date' => $line['date'],
                    'kind' => $line['kind'],
                    'number' => $line['number'],
                    'href' => $line['href'],
                    'in' => $in,
                    'out' => $out,
                    'balance' => WarehouseReceipt::formatQuantity($balance),
                ];
            });
    }
}
