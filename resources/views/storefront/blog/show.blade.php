@extends('layouts.storefront')

@section('title', $blogPost->title.' — '.($generalSettings['site_title'] ?? 'Tisilo'))
@section('meta_description', $blogPost->excerpt ?: strip_tags($blogPost->content))
@section('content')
    <section class="bg-slate-50 py-7 sm:py-10">
        <div class="storefront-shell">
            <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('store.home') }}" class="hover:text-purple-700">{{ __('Home') }}</a><span>/</span>
                <a href="{{ route('store.blog') }}" class="hover:text-purple-700">Blog</a><span>/</span><span class="text-slate-900">{{ $blogPost->title }}</span>
            </nav>
            <article class="mx-auto max-w-5xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                @if($blogPost->featured_image)
                    <img src="{{ asset('storage/'.ltrim($blogPost->featured_image, '/')) }}" alt="{{ $blogPost->title }}" class="max-h-[540px] w-full object-cover">
                @endif
                <div class="px-5 py-7 sm:px-10 sm:py-10 lg:px-14">
                    @if($blogPost->category)<span class="rounded-full bg-purple-50 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-purple-800">{{ $blogPost->category }}</span>@endif
                    <h1 class="mt-4 text-3xl font-black leading-tight text-slate-950 sm:text-5xl">{{ $blogPost->title }}</h1>
                    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-500">
                        <span>{{ $blogPost->published_at?->format('d M Y') }}</span>
                        @if($blogPost->author_name)<span>·</span><span>{{ $blogPost->author_name }}</span>@endif
                    </div>
                    @if($blogPost->excerpt)<p class="mt-6 border-l-4 border-purple-500 pl-4 text-lg leading-8 text-slate-600">{{ $blogPost->excerpt }}</p>@endif
                    <div class="storefront-content mt-8 max-w-none">{!! $blogPost->content !!}</div>
                </div>
            </article>
            @if($relatedPosts->isNotEmpty())
                <section class="mx-auto mt-10 max-w-5xl">
                    <h2 class="mb-4 text-2xl font-black text-slate-950">আরও পড়ুন</h2>
                    <div class="grid gap-4 md:grid-cols-3">
                        @foreach($relatedPosts as $post)
                            <a href="{{ route('store.blog.show', $post) }}" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:shadow-md">
                                <div class="aspect-[16/10] bg-gradient-to-br from-purple-100 to-orange-100">@if($post->featured_image)<img src="{{ asset('storage/'.ltrim($post->featured_image, '/')) }}" alt="{{ $post->title }}" class="h-full w-full object-cover">@endif</div>
                                <div class="p-4"><p class="text-xs text-slate-500">{{ $post->published_at?->format('d M Y') }}</p><h3 class="mt-2 line-clamp-2 font-black text-slate-900 group-hover:text-purple-700">{{ $post->title }}</h3></div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </section>
@endsection
