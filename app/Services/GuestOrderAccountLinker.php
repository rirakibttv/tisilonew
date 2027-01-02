<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use App\Support\CustomerPhone;
use Illuminate\Support\Str;

class GuestOrderAccountLinker
{
    private bool $guestAccountsLoaded = false;

    /** @var array<string, User> */
    private array $guestAccountsByPhone = [];

    private bool $registeredAccountsLoaded = false;

    /** @var array<string, User> */
    private array $registeredAccountsByPhone = [];

    public function recordGuestOrder(Order $order): void
    {
        $phone = CustomerPhone::normalize($order->customer_phone);
        if ($phone === '') {
            return;
        }

        $existingAccount = $this->findRegisteredAccount($order->customer_phone);
        if ($existingAccount) {
            $order->forceFill(['user_id' => $existingAccount->getKey()])->save();
            $this->saveAddressFromOrder($existingAccount, $order);

            return;
        }

        $guest = $this->findGuestAccount($order->customer_phone);
        if (! $guest) {
            $guest = User::query()->create([
                'name' => $order->customer_name,
                'email' => 'guest+'.hash('sha256', $phone).'@guest.tisilo.invalid',
                'phone' => $order->customer_phone,
                'password' => Str::random(64),
                'role' => UserRole::Customer,
                'status' => UserStatus::Active,
                'is_guest' => true,
            ]);
        } else {
            $guest->forceFill([
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
                'status' => UserStatus::Active,
            ])->save();
        }

        $this->guestAccountsByPhone[$phone] = $guest;

        $order->forceFill(['user_id' => $guest->getKey()])->save();
        $this->saveAddressFromOrder($guest, $order);
    }

    public function findGuestAccount(mixed $phone): ?User
    {
        $normalized = CustomerPhone::normalize($phone);
        if ($normalized === '') {
            return null;
        }

        $exact = User::query()
            ->where('role', UserRole::Customer->value)
            ->where('is_guest', true)
            ->where('phone', trim((string) $phone))
            ->first();
        if ($exact) {
            $this->guestAccountsByPhone[$normalized] = $exact;

            return $exact;
        }

        if (! $this->guestAccountsLoaded) {
            $this->guestAccountsByPhone = User::query()
                ->where('role', UserRole::Customer->value)
                ->where('is_guest', true)
                ->whereNotNull('phone')
                ->get()
                ->mapWithKeys(fn (User $user): array => [CustomerPhone::normalize($user->phone) => $user])
                ->all();
            $this->guestAccountsLoaded = true;
        }

        return $this->guestAccountsByPhone[$normalized] ?? null;
    }

    public function findRegisteredAccount(mixed $phone): ?User
    {
        $normalized = CustomerPhone::normalize($phone);
        if ($normalized === '') {
            return null;
        }

        $exact = User::query()
            ->where('role', UserRole::Customer->value)
            ->where('is_guest', false)
            ->where('phone', trim((string) $phone))
            ->first();
        if ($exact) {
            $this->registeredAccountsByPhone[$normalized] = $exact;

            return $exact;
        }

        if (! $this->registeredAccountsLoaded) {
            $this->registeredAccountsByPhone = User::query()
                ->where('role', UserRole::Customer->value)
                ->where('is_guest', false)
                ->whereNotNull('phone')
                ->get()
                ->mapWithKeys(fn (User $user): array => [CustomerPhone::normalize($user->phone) => $user])
                ->all();
            $this->registeredAccountsLoaded = true;
        }

        return $this->registeredAccountsByPhone[$normalized] ?? null;
    }

    public function linkFor(User $user): void
    {
        $phone = CustomerPhone::normalize($user->phone);
        if ($phone === '') {
            return;
        }

        Order::query()
            ->whereNull('user_id')
            ->whereNotNull('customer_phone')
            ->orderBy('id')
            ->chunkById(500, function ($orders) use ($phone, $user): void {
                $matchingIds = [];

                foreach ($orders as $order) {
                    if (CustomerPhone::normalize($order->customer_phone) !== $phone) {
                        continue;
                    }

                    $matchingIds[] = $order->getKey();
                    $this->saveAddressFromOrder($user, $order);
                }

                if ($matchingIds !== []) {
                    Order::query()->whereIn('id', $matchingIds)->update(['user_id' => $user->getKey()]);
                }
            });
    }

    private function saveAddressFromOrder(User $user, Order $order): void
    {
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : [];
        $addressLine = trim((string) ($shipping['address_line'] ?? ''));
        $district = trim((string) ($shipping['district'] ?? ''));

        if ($addressLine === '' || $district === '') {
            return;
        }

        $existing = CustomerAddress::query()
            ->where('user_id', $user->getKey())
            ->where('address_line', $addressLine)
            ->where('district', $district)
            ->where('thana', $shipping['upazila'] ?? null)
            ->exists();

        if ($existing) {
            return;
        }

        if ($user->is_guest) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create([
            'label' => 'Home',
            'recipient_name' => $order->customer_name,
            'phone' => $order->customer_phone,
            'address_line' => $addressLine,
            'district' => $district,
            'thana' => $shipping['upazila'] ?? null,
            'postal_code' => $shipping['postal_code'] ?? null,
            'is_default' => ! $user->addresses()->where('is_default', true)->exists(),
        ]);
    }
}
