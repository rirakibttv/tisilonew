<?php

namespace App\Filament\Seller\Resources\ProductSubmissions\Pages;

use App\Enums\VendorListingStatus;
use App\Filament\Resources\Products\Pages\CreateProduct as CreateCatalogProduct;
use App\Filament\Seller\Resources\ProductSubmissions\ProductSubmissionResource;
use App\Support\SellerAccess;

class CreateProductSubmission extends CreateCatalogProduct
{
    protected static string $resource = ProductSubmissionResource::class;

    public function getTitle(): string
    {
        return 'Submit Product for Approval';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = parent::mutateFormDataBeforeCreate($data);
        $data['submitted_by_vendor_id'] = SellerAccess::currentVendor()?->getKey();
        $data['status'] = VendorListingStatus::Pending->value;
        $data['featured'] = false;

        return $data;
    }
}
