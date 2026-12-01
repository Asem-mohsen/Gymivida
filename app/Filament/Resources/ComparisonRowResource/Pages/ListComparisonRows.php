<?php

namespace App\Filament\Resources\ComparisonRowResource\Pages;

use App\Filament\Resources\ComparisonRowResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListComparisonRows extends ListRecords
{
    protected static string $resource = ComparisonRowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view')
                ->label('View /compare')
                ->url(fn () => route('compare.index', ['locale' => 'en']))
                ->openUrlInNewTab()
                ->color('gray'),
            Actions\CreateAction::make(),
        ];
    }
}
