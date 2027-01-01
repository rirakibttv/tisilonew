@extends('layouts.storefront')

@php
    $contentPageTitle = $page['title'].' — '.($generalSettings['site_title'] ?? 'Tisilo');
    $contentMetaDescription = \App\Support\SeoMetadata::description(
        $page['description'] ?? null,
        $page['title'],
    );
@endphp
@section('title', $contentPageTitle)
@section('meta_description', $contentMetaDescription)

@section('content')
    <section class="bg-slate-50 py-10 sm:py-14">
        <div class="storefront-shell">
            <nav class="mb-6 flex items-center gap-2 text-xs font-semibold text-slate-500" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('store.home') }}" class="transition hover:text-purple-700">{{ __('Home') }}</a>
                <span>/</span>
                <span class="text-slate-900">{{ $page['name'] }}</span>
            </nav>

            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="bg-gradient-to-r from-purple-950 via-purple-800 to-fuchsia-800 px-6 py-10 text-white sm:px-12 sm:py-14">
                    <p class="text-xs font-black uppercase tracking-[0.22em] text-purple-200">{{ __('Tisilo Supermarket') }}</p>
                    <h1 class="mt-3 max-w-3xl text-3xl font-black sm:text-5xl">{{ $page['title'] }}</h1>
                </div>

                <div class="grid gap-10 p-6 sm:p-10 lg:grid-cols-[minmax(0,1fr)_280px] lg:p-12">
                    <article class="storefront-content max-w-none">
                        {!! $page['description'] !!}
                    </article>

                    <aside class="h-fit rounded-2xl border border-purple-100 bg-purple-50 p-6">
                        <h2 class="text-lg font-black text-slate-950">{{ __('Need Help?') }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ __('Our support team will assist with order and product information.') }}</p>
                        <div class="mt-5 space-y-3 text-sm font-bold text-slate-800">
                            @if(filled($contactSettings['phone'] ?? $contactSettings['hotline'] ?? null))
                                <a href="tel:{{ $contactSettings['phone'] ?? $contactSettings['hotline'] }}" class="flex items-center gap-2 transition hover:text-purple-700">
                                    @svg('heroicon-o-phone', 'size-5 text-purple-700')
                                    {{ $contactSettings['phone'] ?? $contactSettings['hotline'] }}
                                </a>
                            @endif
                            @if(filled($contactSettings['email'] ?? null))
                                <a href="mailto:{{ $contactSettings['email'] }}" class="flex items-center gap-2 break-all transition hover:text-purple-700">
                                    @svg('heroicon-o-envelope', 'size-5 shrink-0 text-purple-700')
                                    {{ $contactSettings['email'] }}
                                </a>
                            @endif
                        </div>
                        @if(($page['slug'] ?? null) === 'contact-us')
                            <form action="{{ route('store.contact.message.store') }}" method="POST" class="mt-6 space-y-3 border-t border-purple-100 pt-5">
                                @csrf
                                @if(session('contact_message_sent'))
                                    <p class="rounded-lg bg-emerald-50 p-3 text-sm font-semibold text-emerald-700">{{ session('contact_message_sent') }}</p>
                                @endif
                                <label class="block text-xs font-bold text-slate-700">{{ __('Full Name') }}
                                    <input name="full_name" required maxlength="150" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal" value="{{ old('full_name') }}">
                                </label>
                                <label class="block text-xs font-bold text-slate-700">{{ __('Mobile') }}
                                    <input name="mobile" maxlength="32" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal" value="{{ old('mobile') }}">
                                </label>
                                <label class="block text-xs font-bold text-slate-700">{{ __('Email') }}
                                    <input type="email" name="email" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal" value="{{ old('email') }}">
                                </label>
                                <label class="block text-xs font-bold text-slate-700">{{ __('Subject') }}
                                    <input name="subject" required maxlength="200" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal" value="{{ old('subject') }}">
                                </label>
                                <label class="block text-xs font-bold text-slate-700">{{ __('Message') }}
                                    <textarea name="message" required maxlength="5000" rows="4" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal">{{ old('message') }}</textarea>
                                </label>
                                @if($errors->any())
                                    <p class="text-xs font-semibold text-rose-700">{{ $errors->first() }}</p>
                                @endif
                                <button type="submit" class="w-full rounded-xl bg-purple-700 px-4 py-3 text-sm font-black text-white transition hover:bg-purple-800">{{ __('Send Message') }}</button>
                            </form>
                        @endif
                        <a href="{{ route('store.shop.index') }}" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-purple-700 px-4 py-3 text-sm font-black text-white transition hover:bg-purple-800">{{ __('Shop Now') }}</a>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection
