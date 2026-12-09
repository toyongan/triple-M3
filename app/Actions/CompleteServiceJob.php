<?php

namespace App\Actions;

use App\Models\Commission;
use App\Models\Invoice;
use App\Models\InventoryItem;
use App\Models\ServiceJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteServiceJob
{
    public function complete(ServiceJob $serviceJob): void
    {
        DB::transaction(function () use ($serviceJob): void {
            $job = ServiceJob::query()->lockForUpdate()->findOrFail($serviceJob->id);
            $job->update(['status' => 'Completed']);

            if ($job->invoice()->exists()) {
                return;
            }

            $partsByItem = $job->parts()
                ->select('inventory_item_id')
                ->selectRaw('SUM(quantity) as quantity')
                ->groupBy('inventory_item_id')
                ->get();

            foreach ($partsByItem as $part) {
                $item = InventoryItem::query()->lockForUpdate()->findOrFail($part->inventory_item_id);
                if ($item->stock < $part->quantity) {
                    throw ValidationException::withMessages([
                        'inventory' => "Not enough stock for {$item->name}. Adjust the parts used or restock the item before completing this job.",
                    ]);
                }

                $item->decrement('stock', $part->quantity);
            }

            $partsTotal = (float) $job->parts()->sum(DB::raw('quantity * unit_price'));
            $subtotal = (float) $job->labor_cost + $partsTotal;
            $tax = $subtotal * 0.12;

            Invoice::create([
                'invoice_number' => 'INV-'.now()->format('ymd').'-'.\str_pad((string) (Invoice::count() + 1), 3, '0', STR_PAD_LEFT),
                'service_job_id' => $job->id,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
            ]);

            if ($job->technician_id) {
                Commission::firstOrCreate(
                    ['service_job_id' => $job->id],
                    ['technician_id' => $job->technician_id, 'rate' => 10, 'amount' => $subtotal * 0.10],
                );
            }
        });
    }
}
