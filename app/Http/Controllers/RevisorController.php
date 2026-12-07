<?php

namespace App\Http\Controllers;

use App\Mail\BecomeRevisor;
use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class RevisorController extends Controller
{
    public function index()
    {
        $article_to_check = Article::whereNull('is_accepted')->first();

        return view('revisor.index', compact('article_to_check'));
    }

    public function accept(Article $article)
    {
        $article->setAccepted(true);

        return redirect()
            ->back()
            ->with('message', "Hai accettato l'articolo {$article->title}");
    }

    public function reject(Article $article)
    {
        $article->setAccepted(false);

        return redirect()
            ->back()
            ->with('message', "Hai rifiutato l'articolo {$article->title}");
    }

    public function becomeRevisor()
    {
        Mail::to('admin@presto.it')->send(new BecomeRevisor(Auth::user()));

        return redirect()
            ->route('homepage')
            ->with('message', 'Complimenti, hai richiesto di diventare revisor');
    }

    public function makeRevisor(User $user)
    {
        Artisan::call('app:make-user-revisor', ['email' => $user->email]);

        return redirect()
            ->route('homepage')
            ->with('message', "L'utente {$user->name} è ora revisore");
    }
}
