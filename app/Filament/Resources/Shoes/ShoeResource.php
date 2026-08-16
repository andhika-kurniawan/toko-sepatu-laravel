<?php

namespace App\Filament\Resources\Shoes;

use App\Filament\Resources\Shoes\Pages\CreateShoe;
use App\Filament\Resources\Shoes\Pages\EditShoe;
use App\Filament\Resources\Shoes\Pages\ListShoes;
use App\Models\Shoe;
use BackedEnum;
use Filament\Resources\Resource;

// --- IMPORT UNTUK FORM ---
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;

// --- IMPORT UNTUK TABLE ---
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;

// --- KUNCI PENYELESAIAN ERROR (MENYONTEK DARI CATEGORY) ---
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
// ----------------------------------------------------------

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShoeResource extends Resource
{
    protected static ?string $model = Shoe::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-sport-shoe';

    protected static ?string $recordTitleAttribute = 'Shoe';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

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
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('category.name'),

                ImageColumn::make('thumbnail'),

                IconColumn::make('is_popular')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->label('Popular'),
            ])
            ->filters([
                // Filter Kategori
                SelectFilter::make('category_id')
                    ->label('category')
                    ->relationship('category', 'name'),

                // Filter Brand
                SelectFilter::make('brand_id')
                    ->label('brand')
                    ->relationship('brand', 'name'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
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
