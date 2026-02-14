<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\HtmlOutput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            /* ================= CUSTOMER ================= */
            Select::make('user_id')
                ->label('Customer')
                ->relationship('user', 'name')
                ->required()
                ->disabled(fn ($record) =>
                    $record?->status === OrderStatus::COMPLETED
                    || ! Auth::user()->hasRole('admin')
                ),

            /* ================= PAYMENT METHOD ================= */
            Select::make('payment_method')
                ->options(collect(PaymentMethod::cases())
                    ->mapWithKeys(fn ($c) => [
                        $c->value => ucfirst(str_replace('_', ' ', $c->value))
                    ])
                )
                ->required()
                ->reactive(),

            /* ================= PAYMENT STATUS ================= */
            Radio::make('payment_status')
                ->options([
                    'pending' => 'Pending',
                    'paid'    => 'Paid',
                    'failed'  => 'Failed',
                ])
                ->visible(fn ($get) =>
                    $get('payment_method') === PaymentMethod::MPESA->value
                )
                ->required(),

            /* ================= ORDER STATUS ================= */
            Select::make('status')
                ->options(collect(OrderStatus::cases())
                    ->mapWithKeys(fn ($c) => [
                        $c->value => ucfirst($c->value)
                    ])
                )
                ->required(),

            /* ================= ORDER ITEMS ================= */
            Repeater::make('items')
                ->relationship()
                ->label('Order Items')
                ->schema([

                    Select::make('product_id')
                        ->label('Item')
                        ->options(Product::pluck('name', 'id'))
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $product = Product::find($state);
                            $set('unit_price', $product?->price ?? 0);
                            $set('quantity', 1);
                            $set('total_price', $product?->price ?? 0);
                        }),

                    TextInput::make('quantity')
                        ->numeric()
                        ->default(1)
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            $set(
                                'total_price',
                                $state * (float) $get('unit_price')
                            );
                        }),

                    TextInput::make('unit_price')
                        ->numeric()
                        ->suffix('Kshs')
                        ->disabled()
                        ->dehydrated(),

                    TextInput::make('total_price')
                        ->numeric()
                        ->suffix('Kshs')
                        ->disabled()
                        ->dehydrated(),
                ])
                ->columns(4)
                ->reactive(),

            /* ================= SHIPPING ================= */
            Radio::make('shipping_method')
                ->options([
                    'standard' => 'Standard',
                    'express'  => 'Express',
                ])
                ->reactive()
                ->afterStateUpdated(fn ($state, callable $set) =>
                    $set('shipping_amount', $state === 'express' ? 500 : 200)
                ),

            TextInput::make('shipping_amount')
                ->numeric()
                ->suffix('Kshs')
                ->formatStateUsing(fn ($state) => number_format((float) $state))
                ->dehydrateStateUsing(fn ($state) => str_replace(',', '', $state)),

            /* ================= ORDER TOTAL ================= */
            TextInput::make('total_amount')
                ->label('Total Amount')
                ->numeric()
                ->suffix('Kshs')
                ->disabled() // read-only
                ->reactive()
                ->dehydrated()
                ->formatStateUsing(function ($state, $get) {
                    $items = $get('items') ?? [];
                    $shipping = $get('shipping_amount') ?? 0;
                    $itemsTotal = collect($items)->sum(fn ($item) => ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0));
                    return number_format($itemsTotal + $shipping);
                })
                ->afterStateUpdated(function ($state, callable $set, $get) {
                    $itemsTotal = collect($get('items') ?? [])->sum(fn ($item) => ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0));
                    $set('total_amount', $itemsTotal + ($get('shipping_amount') ?? 0));
                }),

            HtmlOutput::make('total_breakdown')
                ->label('Breakdown')
                ->content(function ($get) {
                    $items = $get('items') ?? [];
                    $shipping = $get('shipping_amount') ?? 0;
                    $lines = [];

                    foreach ($items as $item) {
                        $quantity = $item['quantity'] ?? 0;
                        $unitPrice = $item['unit_price'] ?? 0;
                        $subtotal = $quantity * $unitPrice;
                        $productName = \App\Models\Product::find($item['product_id'] ?? 0)?->name ?? 'Item';
                        $lines[] = "{$productName} x {$quantity} = " . number_format($subtotal) . " Kshs";
                    }

                    $lines[] = "<strong>Shipping:</strong> " . number_format($shipping) . " Kshs";

                    $total = collect($items)->sum(fn ($item) => ($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0)) + $shipping;
                    $lines[] = "<strong>Total:</strong> " . number_format($total) . " Kshs";

                    return implode('<br>', $lines);
                })
                ->extraAttributes(['class' => 'text-sm text-gray-600']),


            /* ================= SHIPPING TRACKING ================= */
            TextInput::make('tracking_number')
                ->label('Tracking Number')
                ->placeholder('e.g. DHL-839202')
                ->visible(fn ($get) =>
                    in_array($get('status'), [
                        OrderStatus::SHIPPED->value,
                        OrderStatus::COMPLETED->value,
                    ])
                ),

            Select::make('shipping_status')
                ->options([
                    'pending'   => 'Pending',
                    'shipped'   => 'Shipped',
                    'delivered' => 'Delivered',
                ])
                ->default('pending'),

            /* ================= NOTES ================= */
            Textarea::make('notes')
                ->columnSpanFull(),
        ]);
    }
}
