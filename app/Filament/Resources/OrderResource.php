<?php

namespace App\Filament\Resources;

use Schema;
use Filament\Forms;
use Filament\Tables;
use App\Models\Order;
use App\Models\Product;
use Filament\Forms\Get;
use Filament\Forms\Set;
use App\Models\Customer;
use Filament\Forms\Form;


use Filament\Tables\Table;
use Doctrine\DBAL\Schema\Column;
use Filament\Resources\Resource;
use Filament\Forms\Components\Group;
use function Laravel\Prompts\select;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;


use Filament\Forms\Components\Section;
use App\Filament\Exports\OrderExporter;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\ExportAction;


use Illuminate\Database\Eloquent\Builder;

use Filament\Forms\Components\Placeholder;
use App\Filament\Resources\OrderResource\Pages;
use Doctrine\DBAL\Schema\Schema as SchemaSchema;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\Factories\Relationship;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Filament\Resources\OrderResource\RelationManagers\OrderDetailRelationManager;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $activeNavigationIcon = 'heroicon-s-rectangle-stack';
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'new')->count();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New Order';
    }
    public static function getGloballySearchableAttributes(): array
    {
        return ['id', 'customer.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'id' => $record->id,
            'name' => $record->customer?->name,
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DateTimePicker::make('tanggal_order')
                    ->required()
                    ->disabled()
                    ->hiddenLabel()
                    ->dehydrated()
                    ->prefix('Date:')

                    ->default(now())
                    ->columnSpanFull(),
                Group::make()
                    ->Schema([

                        Section::make()
                            ->description('Customer information')
                            ->schema([
                                Select::make('customer_id')
                                    ->required()
                                    ->label('Name')
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $customer = Customer::find($state);
                                        $set('phone', $customer->phone ?? null);
                                        $set('address', $customer->address ?? null);
                                    })->relationship('customer', 'name')
                                    ->createOptionForm([
                                        TextInput::make('name'),
                                        TextInput::make('phone'),
                                        TextInput::make('address'),
                                    ]),

                                Placeholder::make('phone')
                                    ->content(fn(Get $get) => Customer::find($get('customer_id'))->phone ?? '-'),
                                Placeholder::make('address')
                                    ->content(fn(Get $get) => Customer::find($get('customer_id'))->address ?? '-'),

                            ])->columns(3),
                        Section::make()
                            ->description('Order Details')
                            ->Schema([
                                Repeater::make('orderDetails')
                                    ->relationship()
                                    ->schema([

                                        select::make('product_id')
                                            ->relationship(
                                                name: 'product',
                                                titleAttribute: 'name',
                                                modifyQueryUsing: fn(\Illuminate\Database\Eloquent\Builder $query) =>
                                                $query->where('is_active', true)
                                            )->reactive()
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->afterStateUpdated(function ($state, Set $set, Get $get) {

                                                $product = Product::find($state);
                                                $price = $product->price ?? 0;
                                                $set('price', $price);
                                                $qty = $get('qty') ?? 1;
                                                $set('qty', $qty);
                                                $subtotal = $price * $qty;
                                                $set('subtotal', $subtotal);

                                                $items = $get('../../orderDetails') ?? [];
                                                $total = collect($items)->sum(fn($item) => $item['subtotal'] ?? 0);
                                                $set('../../total_price', $total);


                                                $tax_rate = $get('../../tax_rate');
                                                $tax_amount = $total * $tax_rate / 100;
                                                $set('../../tax_amount', $tax_amount);
                                                $set('../../total_payment', $total + $tax_amount);


                                                $discount = $get('../../discount') ?? 0;
                                                $discount_amount = $total * $discount / 100;
                                                $set('../../discount_amount', $discount_amount);
                                                $set('../../total_payment', $total - $discount_amount);
                                            })->searchable()
                                            ->columnSpanFull(),
                                        TextInput::make('price')
                                            ->readOnly()
                                            ->numeric()
                                            ->prefix('Rp.')
                                            ->formatStateUsing(fn($state, Get $get) => $state ??
                                                Product::find($get('product_id'))?->price ?? 0),
                                        TextInput::make('qty')
                                            ->numeric()
                                            ->default(1)
                                            ->reactive()
                                            ->minValue(1)
                                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                                $price = $get('price') ?? 0;
                                                $set('subtotal', $price * $state);

                                                $items = $get('../../orderDetails') ?? [];
                                                $total = collect($items)->sum(fn($item) => $item['subtotal'] ?? 0);
                                                $set('../../total_price', $total);

                                                $tax_rate = $get('../../tax_rate');
                                                $tax_amount = $total * $tax_rate / 100;
                                                $set('../../tax_amount', $tax_amount);


                                                $discount = $get('../../discount') ?? 0;
                                                $discount_amount = $total * $discount / 100;
                                                $set('../../discount_amount', $discount_amount);
                                                $set('../../total_payment', $total - $discount_amount + $tax_amount);
                                            })
                                            ->minValue(1)
                                            ->maxValue(function (Get $get) {
                                                $productID = $get('product_id');
                                                $product = Product::find($productID);
                                                return $product->stock ?? 0;
                                            }),





                                        TextInput::make('subtotal')

                                            ->numeric()
                                            ->readOnly()
                                            ->prefix('Rp.'),
                                    ])->columns(2)
                                    ->hiddenLabel()
                                    ->addAction(fn(Forms\Components\Actions\Action  $action) => $action
                                        ->label('Add Product')
                                        ->icon('heroicon-o-plus')
                                        ->color('primary')),
                            ]),




                    ])->columnSpan(2),

                Section::make()
                    ->description('Payment Information')
                    ->schema([
                        Select::make('status')
                            ->options([
                                'new' => 'New',
                                'processing' => 'Processing',
                                'cancelled' => 'Cancelled',
                                'completed' => 'Completed',
                            ])->default('new')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('total_price')
                            ->required()
                            ->numeric()
                            ->prefix('Rp.')
                            ->readOnly()
                            ->columnSpanFull()
                            ->default(0),

                        TextInput::make('tax_rate')
                            ->columnSpan(2)
                            ->default(11)
                            ->suffix('%')
                            ->readOnly(),
                        TextInput::make('tax_amount')
                            ->columnSpan(2)
                            ->default(0)
                            ->prefix('Rp.'),

                        TextInput::make('discount')
                            ->columnSpan(2)
                            ->reactive()
                            ->default(0)
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $discount = floatVal($state) ?? 0;
                                $total_price = $get('total_price') ?? 0;
                                $discount_amount = $total_price * $discount / 100;
                                $set('discount_amount', $discount_amount);
                                $set('total_payment', $total_price - $discount_amount);
                            }),
                        TextInput::make('discount_amount')
                            ->columnSpan(2)
                            ->readOnly()
                            ->prefix('Rp.')

                            ->default(0),
                        TextInput::make('total_payment')
                            ->columnSpanFull()
                            ->prefix('Rp.')
                            ->readOnly()
                            ->default(0),

                        Select::make('payment_method')
                            ->columnSpan(2)
                            ->options([
                                'cash' => 'Cash',
                                'credit' => 'Credit',
                                'debit' => 'Debit',
                                'qris' => 'Qris',
                            ])->default('cash'),
                        Select::make('payment_status')
                            ->columnSpan(2)
                            ->options([
                                'unpaid' => 'Unpaid',
                                'paid' => 'Paid'
                            ])->default('unpaid')
                    ])->columnSpan(1)
                    ->Columns(4),

            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Order ID'),
                Tables\Columns\TextColumn::make('customer.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_price')
                    ->numeric()
                    ->prefix('Rp.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tax_amount')
                    ->numeric()
                    ->prefix('Rp.')
                    ->sortable(),
                Tables\Columns\TextColumn::make('discount')
                    ->suffix('%')
                    ->toggleable()
                    ->toggledHiddenByDefault(),
                Tables\Columns\TextColumn::make('discount_amount')
                    ->numeric()
                    ->prefix('Rp.')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('total_payment')
                    ->numeric()
                    ->prefix('Rp.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_status')
                    ->badge()->color(fn(string $state): string => match ($state) {
                        'unpaid' => 'danger',
                        'paid' => 'success',
                    }),
                Tables\Columns\TextColumn::make('payment_method'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'new' => 'info',
                        'processing' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    }),

                Tables\Columns\TextColumn::make('tanggal_order')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])



            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ])
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(OrderExporter::class)
                    ->label('Download excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            OrderDetailRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
