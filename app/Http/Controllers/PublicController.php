<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function homepage()
    {
        $articles = Article::where('is_accepted', true)
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        return view('welcome', compact('articles'));
    }

    public function setLanguage(string $lang)
    {
        if (in_array($lang, ['it', 'en', 'es'], true)) {
            session()->put('locale', $lang);
        }

        return redirect()->back();
    }

    public function searchArticles(Request $request)
    {
        $query = trim((string) $request->input('query', ''));
        $articles = $query === ''
            ? Article::where('is_accepted', true)->orderBy('created_at', 'desc')->paginate(10)
            : Article::search($query)->where('is_accepted', true)->paginate(10);

        return view('article.searched', ['articles' => $articles, 'query' => $query]);
    }
}
