@extends('layouts.storefront')

@php
    $blogTitle = 'Blog — '.($generalSettings['site_title'] ?? 'Tisilo');
    $blogDescription = 'পণ্য, কেনাকাটা, জীবনধারা ও Tisilo-এর নতুন খবর নিয়ে সর্বশেষ লেখা ও ব্যবহারিক গাইড পড়ুন।';
@endphp

@section('title', $blogTitle)
@section('meta_description', $blogDescription)

@section('content')
    <section class="bg-slate-50 py-7 sm:py-10">
        <div class="storefront-shell">
            <nav class="mb-5 flex items-center gap-2 text-xs font-semibold text-slate-500" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('store.home') }}" class="hover:text-purple-700">{{ __('Home') }}</a><span>/</span><span class="text-slate-900">Blog</span>
            </nav>

            <header class="mb-8 rounded-3xl bg-gradient-to-br from-purple-950 via-purple-800 to-fuchsia-700 px-6 py-9 text-white shadow-sm sm:px-10 sm:py-12">
                <p class="text-xs font-black uppercase tracking-[0.22em] text-purple-200">Tisilo Journal</p>
                <div class="mt-3 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                    <div>
                        <h1 class="text-3xl font-black sm:text-5xl">Tisilo Blog</h1>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-purple-100 sm:text-base">স্মার্ট কেনাকাটা, পণ্য বাছাই, ব্যবহারিক টিপস ও নতুন খবর—সব এক জায়গায়।</p>
                    </div>
                    <form method="GET" action="{{ route('store.blog') }}" class="flex w-full max-w-md items-center rounded-xl bg-white p-1.5 shadow md:w-auto">
                        @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                        <input name="q" value="{{ request('q') }}" type="search" placeholder="লেখা খুঁজুন..." class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm text-slate-800 outline-none ring-0 placeholder:text-slate-400">
                        <button class="rounded-lg bg-purple-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-purple-800">খুঁজুন</button>
                    </form>
                </div>
            </header>

            @if($categories->isNotEmpty())
                <section class="mb-10" aria-labelledby="blog-categories-title">
                    <div class="mb-4 flex items-end justify-between gap-4">
                        <div><h2 id="blog-categories-title" class="text-2xl font-black text-slate-950">বিষয়ভিত্তিক লেখা</h2><p class="mt-1 text-sm text-slate-500">পছন্দের বিষয় বেছে নিয়ে লেখা দেখুন</p></div>
                        @if(request()->filled('category'))<a href="{{ route('store.blog') }}" class="text-sm font-bold text-purple-700">সব লেখা দেখুন</a>@endif
                    </div>
                    <div class="flex gap-3 overflow-x-auto pb-2">
                        @foreach($categories as $category)
                            <a href="{{ route('store.blog', ['category' => $category->category]) }}" class="group min-w-44 rounded-2xl border px-5 py-4 transition hover:-translate-y-0.5 hover:border-purple-300 hover:shadow-sm {{ request('category') === $category->category ? 'border-purple-500 bg-purple-50' : 'border-slate-200 bg-white' }}">
                                <span class="block text-sm font-black text-slate-900">{{ $category->category }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $category->posts_count }} টি লেখা</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($featuredPosts->isNotEmpty() && !request()->filled('q') && !request()->filled('category'))
                <section class="mb-10" aria-labelledby="featured-articles-title">
                    <div class="mb-4"><h2 id="featured-articles-title" class="text-2xl font-black text-slate-950">নির্বাচিত লেখা</h2><p class="mt-1 text-sm text-slate-500">আমাদের টিমের বাছাই করা গাইড ও গল্প</p></div>
                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach($featuredPosts as $post)
                            <a href="{{ route('store.blog.show', $post) }}" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                                <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-purple-100 via-fuchsia-50 to-orange-100">
                                    @if($post->featured_image)<img src="{{ asset('storage/'.ltrim($post->featured_image, '/')) }}" alt="{{ $post->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">@else<div class="flex h-full items-center justify-center text-5xl font-black text-purple-300">T</div>@endif
                                    @if($post->category)<span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1 text-xs font-black text-purple-800 shadow-sm">{{ $post->category }}</span>@endif
                                </div>
                                <div class="p-5">
                                    <p class="text-xs font-semibold text-slate-500">{{ $post->published_at?->format('d M Y') }} @if($post->author_name)<span class="px-1">·</span>{{ $post->author_name }}@endif</p>
                                    <h3 class="mt-2 line-clamp-2 text-lg font-black leading-snug text-slate-950 group-hover:text-purple-700">{{ $post->title }}</h3>
                                    <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $post->excerpt ?: strip_tags($post->content) }}</p>
                                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-black text-purple-700">পুরো লেখাটি পড়ুন <span aria-hidden="true">→</span></span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section aria-labelledby="latest-articles-title">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div><h2 id="latest-articles-title" class="text-2xl font-black text-slate-950">সর্বশেষ লেখা</h2><p class="mt-1 text-sm text-slate-500">নতুন প্রকাশিত লেখা ও গাইড</p></div>
                    <span class="hidden text-sm text-slate-500 sm:block">{{ $latestPosts->total() }} টি লেখা</span>
                </div>
                @if($latestPosts->isNotEmpty())
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($latestPosts as $post)
                            <a href="{{ route('store.blog.show', $post) }}" class="group flex gap-4 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-purple-200 hover:shadow-md">
                                <div class="h-28 w-32 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-purple-100 to-orange-100 sm:h-32 sm:w-36">
                                    @if($post->featured_image)<img src="{{ asset('storage/'.ltrim($post->featured_image, '/')) }}" alt="{{ $post->title }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">@else<div class="flex h-full items-center justify-center text-4xl font-black text-purple-300">T</div>@endif
                                </div>
                                <div class="min-w-0 py-1">
                                    @if($post->category)<span class="text-[11px] font-black uppercase tracking-wide text-purple-700">{{ $post->category }}</span>@endif
                                    <h3 class="mt-1 line-clamp-2 text-sm font-black leading-5 text-slate-900 group-hover:text-purple-700">{{ $post->title }}</h3>
                                    <p class="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">{{ $post->excerpt ?: strip_tags($post->content) }}</p>
                                    <p class="mt-2 text-[11px] font-semibold text-slate-400">{{ $post->published_at?->format('d M Y') }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-7">{{ $latestPosts->links() }}</div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-purple-50 text-2xl text-purple-700">✦</div>
                        <h3 class="mt-4 text-lg font-black text-slate-900">এখনো কোনো লেখা প্রকাশিত হয়নি</h3>
                        <p class="mt-2 text-sm text-slate-500">নতুন লেখা প্রকাশিত হলে এখানে দেখা যাবে।</p>
                    </div>
                @endif
            </section>
        </div>
    </section>
@endsection
