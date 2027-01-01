<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        NewsletterSubscriber::query()->firstOrCreate(
            ['email' => mb_strtolower(trim($data['email']))],
            ['subscribed_at' => now()],
        );

        return response()->json(['message' => 'Thank you! Your subscription is complete.']);
    }
}
