<?php

namespace App\Filament\Resources\ProductTransactions;

use App\Filament\Resources\ProductTransactions\Pages\CreateProductTransaction;
use App\Filament\Resources\ProductTransactions\Pages\EditProductTransaction;
use App\Filament\Resources\ProductTransactions\Pages\ListProductTransactions;
use App\Models\ProductTransaction;
use App\Models\Shoe;
use App\Models\PromoCode;
use BackedEnum;
use Filament\Resources\Resource;

// --- IMPORT UNTUK FORM (FIELD INPUT) ---
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\FileUpload;

// --- IMPORT WIZARD & GRID ---
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Components\Grid;

// --- IMPORT UNTUK TABLE ---
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;

// --- IMPORT ACTION ---
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

// --- IMPORT NOTIFIKASI ---
use Filament\Notifications\Notification;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductTransactionResource extends Resource
{
    protected static ?string $model = ProductTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-shopping-cart';

    protected static ?string $recordTitleAttribute = 'Product Transaction';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Wizard::make([
                // --- LANGKAH 1: PRODUCT AND PRICE ---
                Step::make('Product and Price')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('shoe_id')
                                    ->relationship('shoe', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $shoe = Shoe::find($state);
                                        $price = $shoe ? $shoe->price : 0;
                                        $quantity = $get('quantity') ?? 1;
                                        $subTotalAmount = $price * $quantity;

                                        $set('price', $price);
                                        $set('sub_total_amount', $subTotalAmount);

                                        $discount = $get('discount_amount') ?? 0;
                                        $grandTotalAmount = $subTotalAmount - $discount;
                                        $set('grand_total_amount', $grandTotalAmount);

                                        $sizes = $shoe ? $shoe->sizes->pluck('size', 'id')->toArray() : [];
                                        $set('shoe_sizes', $sizes);
                                    })
                                    ->afterStateHydrated(function (callable $get, callable $set, $state) {
                                        $shoeId = $state;
                                        if ($shoeId) {
                                            $shoe = Shoe::find($shoeId);
                                            $sizes = $shoe ? $shoe->sizes->pluck('size', 'id')->toArray() : [];
                                            $set('shoe_sizes', $sizes);
                                        }
                                    }),

                                Select::make('shoe_size')
                                    ->label('Shoe Size')
                                    ->options(function (callable $get) {
                                        $sizes = $get('shoe_sizes');
                                        return is_array($sizes) ? $sizes : [];
                                    })
                                    ->required()
                                    ->live(),

                                TextInput::make('quantity')
                                    ->required()
                                    ->numeric()
                                    ->prefix('Qty')
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $price = $get('price');
                                        $quantity = $state;
                                        $subTotalAmount = $price * $quantity;

                                        $set('sub_total_amount', $subTotalAmount);

                                        $discount = $get('discount_amount') ?? 0;
                                        $grandTotalAmount = $subTotalAmount - $discount;
                                        $set('grand_total_amount', $grandTotalAmount);
                                    }),

                                Select::make('promo_code_id')
                                    ->relationship('promoCode', 'code')
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $subTotalAmount = $get('sub_total_amount');
                                        $promoCode = PromoCode::find($state);
                                        $discount = $promoCode ? $promoCode->discount_amount : 0;

                                        $set('discount_amount', $discount);

                                        $grandTotalAmount = $subTotalAmount - $discount;
                                        $set('grand_total_amount', $grandTotalAmount);
                                    }),

                                TextInput::make('sub_total_amount')
                                    ->required()
                                    ->readOnly()
                                    ->numeric()
                                    ->prefix('IDR'),

                                TextInput::make('grand_total_amount')
                                    ->required()
                                    ->readOnly()
                                    ->numeric()
                                    ->prefix('IDR'),

                                TextInput::make('discount_amount')

                                    ->required()
                                    ->numeric()
                                    ->prefix('IDR'),
                            ])
                    ]),

                // --- LANGKAH 2: CUSTOMER INFORMATION ---
                Step::make('Customer Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('phone')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('email')
                                    ->required()
                                    ->maxLength(255),

                                Textarea::make('address')
                                    ->rows(5)
                                    ->required(),

                                TextInput::make('city')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('post_code')
                                    ->required()
                                    ->maxLength(255),
                            ]),
                    ]),

                // --- LANGKAH 3: PAYMENT INFORMATION ---
                Step::make('Payment Information')
                    ->schema([
                        TextInput::make('booking_trx_id')
                            ->required()
                            ->maxLength(255),

                        ToggleButtons::make('is_paid')
                            ->label('Apakah sudah membayar?')
                            ->boolean()
                            ->grouped()
                            ->icons([
                                true => 'heroicon-o-pencil',
                                false => 'heroicon-o-clock',
                            ])
                            ->required(),

                        FileUpload::make('proof')
                            ->image()
                            ->required(),
                    ]),
            ])
            ->columnSpan('full')
            ->skippable()
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('shoe.thumbnail'),

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('booking_trx_id')
                    ->searchable(),

                IconColumn::make('is_paid')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->label('Terverifikasi'),
            ])
            ->filters([
                SelectFilter::make('shoe_id')
                    ->label('shoe')
                    ->relationship('shoe', 'name'),
            ])
            ->actions([
                EditAction::make(),
                ViewAction::make(),

                Action::make('approve')
                    ->label('Approve')
                    ->action(function (ProductTransaction $record) {
                        $record->is_paid = true;
                        $record->save();

                        Notification::make()
                            ->title('Order Approved')
                            ->success()
                            ->body('The order has been successfully approved.')
                            ->send();
                    })
                    ->color('success')
                    ->requiresConfirmation()
                    // --- KODE AJAIB UNTUK MENYEMBUNYIKAN TOMBOL JIKA SUDAH BAYAR ---
                    ->hidden(fn (ProductTransaction $record) => $record->is_paid),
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
            'index' => ListProductTransactions::route('/'),
            'create' => CreateProductTransaction::route('/create'),
            'edit' => EditProductTransaction::route('/{record}/edit'),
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
