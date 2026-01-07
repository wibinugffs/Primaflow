<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function afterSave(): void
    {
        $order = $this->record;

        // cek status apakah benar2 berubah
        if ($order->wasChanged('status') && $order->status === 'completed') {

            $order->load('orderDetails.product');

            foreach ($order->orderDetails as $detail) {
                if ($detail->product) {
                    $detail->product->decrement('stock', $detail->qty);
                }
            }
        }
    }
}
