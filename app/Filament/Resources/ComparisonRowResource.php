<?php

namespace App\Filament\Resources;

use App\Enums\ComparisonStatus;
use App\Filament\Resources\ComparisonRowResource\Pages;
use App\Models\ComparisonRow;
use App\Models\Feature;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Rows of the public /compare tables. Gymivida's status must reflect what the
 * product does today: only mark "Available" once the feature is live.
 */
class ComparisonRowResource extends Resource
{
    protected static ?string $model = ComparisonRow::class;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationGroup = 'Content Management';

    protected static ?string $modelLabel = 'Comparison Row';

    protected static ?string $pluralModelLabel = 'Comparison Rows';

    public static function form(Form $form): Form
    {
        $alternatives = [
            'spreadsheet' => 'Spreadsheets',
            'manual' => 'Paper & manual',
            'traditional' => 'Traditional software',
        ];

        return $form->schema([
            Forms\Components\Section::make('Row')
                ->schema([
                    Forms\Components\TextInput::make('key')
                        ->required()
                        ->maxLength(100)
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->helperText('Stable id, used as the row anchor (#cmp-key).'),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('Order')
                        ->integer()
                        ->minValue(0)
                        ->required()
                        ->default(fn () => (ComparisonRow::query()->max('sort_order') ?? 0) + 1),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Shown on the website')
                        ->default(true),
                    Forms\Components\Select::make('feature_keys')
                        ->label('Linked plan features')
                        ->multiple()
                        ->options(fn () => Feature::query()->orderBy('id')->get()
                            ->mapWithKeys(fn (Feature $f) => [$f->key => $f->getTranslation('name', 'en').($f->is_active ? '' : ' (inactive)')])
                            ->all())
                        ->helperText('Plans that include ALL of these (active) features are listed under Gymivida\'s answer. Leave empty for no plan list.')
                        ->columnSpanFull(),
                ])
                ->columns(3),

            Forms\Components\Tabs::make('Content')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Feature')
                        ->schema([
                            Forms\Components\TextInput::make('dimension_en')->label('Name (English)')->required()->maxLength(255),
                            Forms\Components\TextInput::make('dimension_ar')->label('Name (العربية)')->required()->maxLength(255),
                            Forms\Components\Textarea::make('description_en')->label('What it means (English)')->rows(2),
                            Forms\Components\Textarea::make('description_ar')->label('What it means (العربية)')->rows(2),
                            Forms\Components\Textarea::make('vendor_question_en')->label('Question to ask any vendor (English)')->rows(2),
                            Forms\Components\Textarea::make('vendor_question_ar')->label('Question to ask any vendor (العربية)')->rows(2),
                        ])
                        ->columns(2),

                    Forms\Components\Tabs\Tab::make('Gymivida')
                        ->schema([
                            Forms\Components\Select::make('gymivida_status')
                                ->label('Gymivida status')
                                ->options(ComparisonStatus::options(includeVaries: false))
                                ->required()
                                ->native(false)
                                ->helperText('Only "Available" once it works in the live product. Use "Planned" for roadmap items.')
                                ->columnSpanFull(),
                            Forms\Components\Textarea::make('gymivida_note_en')->label('Note (English)')->rows(3),
                            Forms\Components\Textarea::make('gymivida_note_ar')->label('Note (العربية)')->rows(3),
                        ])
                        ->columns(2),

                    ...collect($alternatives)->map(fn (string $label, string $alt) => Forms\Components\Tabs\Tab::make($label)
                        ->schema([
                            Forms\Components\Select::make("{$alt}_status")
                                ->label("$label status")
                                ->options(ComparisonStatus::options())
                                ->required()
                                ->native(false)
                                ->helperText('Describe the typical case, never a named product. Use "Varies by vendor" when there is no single answer.')
                                ->columnSpanFull(),
                            Forms\Components\Textarea::make("{$alt}_note_en")->label('Note (English)')->rows(2),
                            Forms\Components\Textarea::make("{$alt}_note_ar")->label('Note (العربية)')->rows(2),
                        ])
                        ->columns(2))->values()->all(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $statusColor = fn ($state) => match ($state instanceof ComparisonStatus ? $state : ComparisonStatus::tryFrom((string) $state)) {
            ComparisonStatus::Available => 'success',
            ComparisonStatus::Partial => 'warning',
            ComparisonStatus::Planned => 'info',
            ComparisonStatus::NotSupported => 'danger',
            default => 'gray',
        };
        $statusLabel = fn ($state) => $state instanceof ComparisonStatus ? $state->label('en') : (string) $state;

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('Order')->sortable(),
                Tables\Columns\TextColumn::make('dimension_en')->label('Feature')->searchable()->wrap(),
                Tables\Columns\TextColumn::make('gymivida_status')->label('Gymivida')->badge()
                    ->formatStateUsing($statusLabel)->color($statusColor),
                Tables\Columns\TextColumn::make('spreadsheet_status')->label('Spreadsheets')->badge()
                    ->formatStateUsing($statusLabel)->color($statusColor)->toggleable(),
                Tables\Columns\TextColumn::make('manual_status')->label('Paper')->badge()
                    ->formatStateUsing($statusLabel)->color($statusColor)->toggleable(),
                Tables\Columns\TextColumn::make('traditional_status')->label('Traditional')->badge()
                    ->formatStateUsing($statusLabel)->color($statusColor)->toggleable(),
                Tables\Columns\IconColumn::make('is_active')->label('Shown')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                Tables\Filters\SelectFilter::make('gymivida_status')
                    ->label('Gymivida status')
                    ->options(ComparisonStatus::options(includeVaries: false)),
                Tables\Filters\TernaryFilter::make('is_active')->label('Shown'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComparisonRows::route('/'),
            'create' => Pages\CreateComparisonRow::route('/create'),
            'edit' => Pages\EditComparisonRow::route('/{record}/edit'),
        ];
    }
}
