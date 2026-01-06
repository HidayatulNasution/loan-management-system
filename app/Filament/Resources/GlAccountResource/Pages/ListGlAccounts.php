<?php

namespace App\Filament\Resources\GlAccountResource\Pages;

use App\Filament\Resources\GlAccountResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGlAccounts extends ListRecords
{
    protected static string $resource = GlAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
