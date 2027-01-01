<?php

namespace App\Filament\Seller\Resources\ProductSubmissions\Pages;

use App\Filament\Seller\Resources\ProductSubmissions\ProductSubmissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProductSubmissions extends ListRecords
{
    protected static string $resource = ProductSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Submit New Product')];
    }
}
