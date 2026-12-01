<?php

namespace App\Filament\Resources\ComparisonRowResource\Pages;

use App\Filament\Resources\ComparisonRowResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditComparisonRow extends EditRecord
{
    protected static string $resource = ComparisonRowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
