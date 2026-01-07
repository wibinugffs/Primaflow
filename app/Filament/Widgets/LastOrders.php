<?php

namespace App\Filament\Widgets;

use Filament\Tables;
use App\Models\Order;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LastOrders extends BaseWidget
{
    protected static ?int $sort = 5;
    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->latest()
                    ->take(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Order ID'),
                Tables\Columns\TextColumn::make('customer.name')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_payment')
                    ->numeric()
                    ->prefix('Rp.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_order')
                    ->date()
                    ->sortable(),
            ])->paginated(false);
    }
}
