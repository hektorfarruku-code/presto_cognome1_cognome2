<footer class="bg-body-tertiary text-center text-lg-start mt-5 border-top">
    <div class="container p-4">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <h5 class="text-uppercase mb-1">Presto.it</h5>
                <p class="text-muted mb-0">© {{ date('Y') }} Presto.it</p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                @auth
                    @if (!Auth::user()->is_revisor)
                        <p class="mb-1">{{ __('ui.becomeRevisorTitle') }}</p>
                        <p class="small text-muted mb-2">{{ __('ui.becomeRevisorText') }}</p>
                        <a href="{{ route('become.revisor') }}" class="btn btn-success btn-sm">
                            {{ __('ui.becomeRevisorBtn') }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</footer>
