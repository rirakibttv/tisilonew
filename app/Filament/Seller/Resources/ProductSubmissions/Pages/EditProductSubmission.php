<?php

namespace App\Filament\Seller\Resources\ProductSubmissions\Pages;

use App\Enums\VendorListingStatus;
use App\Filament\Resources\Products\Pages\EditProduct as EditCatalogProduct;
use App\Filament\Seller\Resources\ProductSubmissions\ProductSubmissionResource;

class EditProductSubmission extends EditCatalogProduct
{
    protected static string $resource = ProductSubmissionResource::class;

    public function getTitle(): string
    {
        return 'Edit Product Submission';
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);
        $data['status'] = VendorListingStatus::Pending->value;
        $data['featured'] = false;

        return $data;
    }
}
