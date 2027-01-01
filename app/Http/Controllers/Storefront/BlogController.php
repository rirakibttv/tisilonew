<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $posts = BlogPost::query()->published();

        if ($category = $request->string('category')->trim()->toString()) {
            $posts->where('category', $category);
        }

        if ($search = $request->string('q')->trim()->toString()) {
            $posts->where(fn ($query) => $query
                ->where('title', 'like', '%'.$search.'%')
                ->orWhere('excerpt', 'like', '%'.$search.'%')
                ->orWhere('content', 'like', '%'.$search.'%'));
        }

        $featuredPosts = (clone $posts)->where('is_featured', true)->latest('published_at')->take(3)->get();
        $latestPosts = (clone $posts)->latest('published_at')->paginate(9)->withQueryString();
        $categories = BlogPost::query()->published()
            ->whereNotNull('category')->where('category', '!=', '')
            ->selectRaw('category, count(*) as posts_count')
            ->groupBy('category')->orderBy('category')->get();

        return view('storefront.blog.index', compact('featuredPosts', 'latestPosts', 'categories'));
    }

    public function show(BlogPost $blogPost): View
    {
        abort_unless($blogPost->status === 'published' && $blogPost->published_at?->isPast(), 404);

        $relatedPosts = BlogPost::query()->published()
            ->whereKeyNot($blogPost->getKey())
            ->when($blogPost->category, fn ($query) => $query->where('category', $blogPost->category))
            ->latest('published_at')->take(3)->get();

        return view('storefront.blog.show', compact('blogPost', 'relatedPosts'));
    }
}
