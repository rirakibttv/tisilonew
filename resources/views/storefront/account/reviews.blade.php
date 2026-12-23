@extends('storefront.account.layout')

@section('title', __($filter === 'to-review' ? 'To Review' : 'All Reviews').' — Tisilo')

@section('account-content')
    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm">
        @if(session('review_submitted'))
            <p role="status" class="m-5 rounded-xl bg-emerald-50 p-4 font-bold text-emerald-700">{{ session('review_submitted') }}</p>
        @endif
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <p class="text-xs font-black uppercase tracking-[0.15em] text-violet-600">{{ __('My Review') }}</p>
            <h1 class="mt-1 text-2xl font-black text-slate-950">{{ __($filter === 'to-review' ? 'To Review' : 'All Reviews') }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ __('Reviews can only be submitted for delivered purchases.') }}</p>
        </div>

        @if($filter === 'to-review')
            <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                @forelse($reviewableItems as $item)
                    <article class="flex flex-col rounded-2xl border border-slate-200 p-4">
                        <div class="flex gap-3">
                            @if(filled($item->product?->featured_image))
                                <img src="{{ asset('storage/'.ltrim($item->product->featured_image, '/')) }}" alt="{{ $item->product->name }}" class="size-16 rounded-xl object-cover">
                            @else
                                <span class="grid size-16 shrink-0 place-items-center rounded-xl bg-slate-100">@svg('heroicon-o-photo', 'size-6 text-slate-400')</span>
                            @endif
                            <div class="min-w-0">
                                <h2 class="line-clamp-2 font-black text-slate-900">{{ $item->product?->name ?? $item->product_name }}</h2>
                                <p class="mt-1 text-xs text-slate-500">{{ $item->order->order_number }}</p>
                                <p class="mt-1 text-xs font-bold text-slate-500">{{ __('Quantity') }} · {{ $item->quantity }}</p>
                            </div>
                        </div>
                        @if($item->product)
                            <button type="button" onclick="document.getElementById('review-{{ $item->id }}').showModal()" class="mt-4 inline-flex justify-center rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-black text-white">{{ __('Write a Review') }}</button>
                            <dialog id="review-{{ $item->id }}" class="m-auto w-[min(92vw,32rem)] rounded-2xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl backdrop:bg-black/60" aria-labelledby="review-title-{{ $item->id }}">
                                <form method="POST" action="{{ route('store.products.reviews.store', $item->product) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="from_account" value="1">
                                    <input type="hidden" name="review_item_id" value="{{ $item->id }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <h2 id="review-title-{{ $item->id }}" class="text-xl font-black">{{ __('Write a Review') }}</h2>
                                        <button type="button" onclick="this.closest('dialog').close()" aria-label="{{ __('Close') }}" class="px-2 text-xl">×</button>
                                    </div>
                                    <p class="font-bold">{{ $item->product->name }}</p>
                                    @if($errors->any() && (string) old('review_item_id') === (string) $item->id)
                                        <ul role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                                    @endif
                                    <label class="block text-sm font-bold">{{ __('Rating') }}
                                        <select name="rating" required class="mt-2 w-full rounded-xl border border-slate-300 p-3">
                                            <option value="">{{ __('Select rating') }}</option>
                                            @for($rating = 5; $rating >= 1; $rating--)
                                                <option value="{{ $rating }}" @selected((string) old('review_item_id') === (string) $item->id && (int) old('rating') === $rating)>{{ $rating }} ★</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <label class="block text-sm font-bold">{{ __('Title') }} ({{ __('Optional') }})
                                        <input name="title" maxlength="150" value="{{ (string) old('review_item_id') === (string) $item->id ? old('title') : '' }}" class="mt-2 w-full rounded-xl border border-slate-300 p-3">
                                    </label>
                                    <label class="block text-sm font-bold">{{ __('Review') }}
                                        <textarea name="review" required minlength="10" maxlength="3000" rows="4" class="mt-2 w-full rounded-xl border border-slate-300 p-3">{{ (string) old('review_item_id') === (string) $item->id ? old('review') : '' }}</textarea>
                                    </label>
                                    <button type="submit" class="rounded-xl bg-violet-600 px-5 py-3 font-bold text-white">{{ __('Submit Review') }}</button>
                                </form>
                            </dialog>
                            @if($errors->any() && (string) old('review_item_id') === (string) $item->id)
                                <script>document.getElementById('review-{{ $item->id }}').showModal();</script>
                            @endif
                        @endif
                    </article>
                @empty
                    <div class="col-span-full py-14 text-center">
                        @svg('heroicon-o-check-badge', 'mx-auto size-12 text-emerald-400')
                        <p class="mt-4 font-black text-slate-800">{{ __('No new products are ready for review') }}</p>
                    </div>
                @endforelse
            </div>
            @if($reviewableItems->hasPages())<div class="border-t border-slate-100 p-5">{{ $reviewableItems->links() }}</div>@endif
        @else
            <div class="divide-y divide-slate-100">
                @forelse($reviews as $review)
                    <article class="p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <a href="{{ $review->product ? route('store.products.show', $review->product) : '#' }}" class="font-black text-slate-900 hover:text-violet-600">{{ $review->product?->name ?? __('Deleted Product') }}</a>
                                <div class="mt-2 flex items-center gap-1 text-amber-500">
                                    @for($i = 1; $i <= 5; $i++)<span>{{ $i <= $review->rating ? '★' : '☆' }}</span>@endfor
                                </div>
                                @if($review->orderItem)
                                    <p class="mt-1 text-xs font-bold text-slate-500">{{ __('Quantity') }} · {{ \App\Models\OrderItem::where('order_id', $review->orderItem->order_id)->where('product_id', $review->product_id)->sum('quantity') }} · {{ $review->orderItem->order?->order_number }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-black {{ $review->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($review->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ __(ucfirst($review->status)) }}</span>
                        </div>
                        @if($review->title)<h3 class="mt-4 font-black text-slate-800">{{ $review->title }}</h3>@endif
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $review->review }}</p>
                    </article>
                @empty
                    <div class="py-16 text-center">@svg('heroicon-o-star', 'mx-auto size-12 text-slate-300')<p class="mt-4 font-black text-slate-800">{{ __('You have not submitted any reviews yet') }}</p></div>
                @endforelse
            </div>
            @if($reviews->hasPages())<div class="border-t border-slate-100 p-5">{{ $reviews->links() }}</div>@endif
        @endif
    </div>
@endsection
