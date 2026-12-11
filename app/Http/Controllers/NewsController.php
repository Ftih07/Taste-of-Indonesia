<?php

namespace App\Http\Controllers;

use App\Models\News;

class NewsController extends Controller
{
    public function index()
    {
        return view('news.index', [
            'articles' => News::where('status', 'published')->latest('date_published')->paginate(9),
        ]);
    }

    public function show(string $slug)
    {
        $article = News::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('news.show', [
            'article' => $article,
            'more' => News::where('status', 'published')->whereKeyNot($article->id)->latest('date_published')->take(3)->get(),
        ]);
    }
}
