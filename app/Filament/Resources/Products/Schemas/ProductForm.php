<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('brand_id')
                    ->label('Brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('name')
                    ->required()
                    ->reactive() // 🔥
                    ->afterStateUpdated(function ($set, $state) {
                        $set('slug', \Str::slug($state));
                    }),

                FileUpload::make('images')
                    ->image()
                    ->multiple()
                    ->directory('products')
                    ->reorderable()
                    ->preserveFilenames()
                    ->required(),

                TextInput::make('slug')
                    ->required()
                    ->disabled() // prevents manual editing
                    ->dehydrated()
                    ->unique(Product::class, 'slug'),

                Textarea::make('description')
                    ->columnSpanFull(),

                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('Kshs.'),

                Toggle::make('is_active')
                    ->required(),

                Toggle::make('is_featured')
                    ->required(),

                Toggle::make('in_stock')
                    ->required(),

                Toggle::make('on_sale')
                    ->required(),
            ]);
    }
}
