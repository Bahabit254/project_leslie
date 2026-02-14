<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Models\Brand;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->reactive() // 🔥
                    ->afterStateUpdated(function ($set, $state) {
                        $set('slug', \Str::slug($state));
                    }),
                TextInput::make('slug')
                    ->required()
                    ->disabled() // prevents manual editing
                    ->dehydrated()
                    ->unique(Brand::class, 'slug'),

                FileUpload::make('image')
                    ->image(),
                    
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
