<nav class="navbar navbar-expand-lg bg-body-tertiary shadow">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('homepage') }}">Presto.it</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" aria-current="page" href="{{ route('homepage') }}">{{ __('ui.home') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" aria-current="page" href="{{ route('article.index') }}">{{ __('ui.allArticles') }}</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        {{ __('ui.categories') }}
                    </a>
                    <ul class="dropdown-menu">
                        @foreach ($categories ?? [] as $category)
                        <li>
                            <a class="dropdown-item text-capitalize"
                                href="{{ route('byCategory', ['category' => $category]) }}">
                                {{ __("ui.{$category->name}") }}
                            </a>
                        </li>
                        @if (!$loop->last)
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @endif
                        @endforeach
                    </ul>
                </li>
                <li class="nav-item my-2 my-lg-0">
                    <form class="d-flex" role="search" action="{{ route('article.search') }}" method="GET">
                        <div class="input-group">
                            <input type="search" name="query" class="form-control w-auto"
                                placeholder="{{ __('ui.searchPlaceholder') }}" aria-label="{{ __('ui.search') }}">
                            <button type="submit" class="btn btn-outline-success">
                                {{ __('ui.search') }}
                            </button>
                        </div>
                    </form>
                </li>
                @auth
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        {{ __('ui.hello') }}, {{ auth()->user()->name }}
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="{{ route('create.article') }}">{{ __('ui.createArticle') }}</a>
                        </li>
                        @if (auth()->user()->is_revisor)
                        <li>
                            <a class="dropdown-item" href="{{ route('revisor.index') }}">
                                {{ __('ui.revisorZone') }}
                                <span class="badge rounded-pill bg-danger ms-1">
                                    {{ \App\Models\Article::toBeRevisedCount() }}
                                </span>
                            </a>
                        </li>
                        @endif
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item" href="#"
                                onclick="event.preventDefault(); document.querySelector('#form-logout').submit();">
                                {{ __('ui.logout') }}
                            </a>
                        </li>
                    </ul>
                    <form action="{{ route('logout') }}" method="POST" class="d-none" id="form-logout">@csrf</form>
                </li>
                @else
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        {{ __('ui.helloUser') }}
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="{{ route('login') }}">{{ __('ui.login') }}</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="{{ route('register') }}">{{ __('ui.register') }}</a></li>
                    </ul>
                </li>
                @endauth
            </ul>

            <div class="d-flex align-items-center">
                <x-_locale lang="it" />
                <x-_locale lang="en" />
                <x-_locale lang="es" />
            </div>
        </div>
    </div>
</nav>
