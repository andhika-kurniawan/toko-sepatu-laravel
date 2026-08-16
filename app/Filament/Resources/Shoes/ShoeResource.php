<?php

namespace App\Filament\Resources\Shoes;

use App\Filament\Resources\Shoes\Pages\CreateShoe;
use App\Filament\Resources\Shoes\Pages\EditShoe;
use App\Filament\Resources\Shoes\Pages\ListShoes;
use App\Filament\Resources\Shoes\Tables\ShoesTable;
use App\Models\Shoe;
use BackedEnum;
use Filament\Resources\Resource;

// --- KEMBALI MENGGUNAKAN SCHEMA SESUAI STANDAR VERSI ANDA ---
use Filament\Schemas\Schema;
use Filament\Tables\Table;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
// ------------------------------------------------------------

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShoeResource extends Resource
{
    protected static ?string $model = Shoe::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-sport-shoe';

    protected static ?string $recordTitleAttribute = 'Shoe';

    // Wajib menggunakan Schema $schema
    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            // Semua inputan dijejerkan langsung tanpa pembungkus Section/Fieldset
            TextInput::make('name')
                ->required()
                ->maxLength(255),

            TextInput::make('price')
                ->required()
                ->numeric()
                ->prefix('IDR'),

            FileUpload::make('thumbnail')
                ->image()
                ->required(),

            Repeater::make('photos')
                ->relationship('photos')
                ->schema([
                    FileUpload::make('photo')
                        ->required(),
                ]),

            Repeater::make('sizes')
                ->relationship('sizes')
                ->schema([
                    TextInput::make('size')
                        ->required(),
                ]),

            Textarea::make('about')
                ->required(),

            Select::make('is_popular')
                ->options([
                    true => 'Popular',
                    false => 'Not Popular',
                ])
                ->required(),

            Select::make('category_id')
                ->relationship('category', 'name')
                ->searchable()
                ->preload()
                ->required(),

            Select::make('brand_id')
                ->relationship('brand', 'name')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('stock')
                ->required()
                ->numeric()
                ->prefix('Qty'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ShoesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShoes::route('/'),
            'create' => CreateShoe::route('/create'),
            'edit' => EditShoe::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
