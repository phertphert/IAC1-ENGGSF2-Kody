<section class="toast-region" data-toast-region aria-label="Feedback notifications">
    @if(session('status'))
    <div class="toast toast-info" data-flash-toast role="status"><i class="toast-icon" aria-hidden="true"><x-action-icon name="info"/></i><span>{{ session('status') }}</span><button type="button" data-toast-dismiss aria-label="Dismiss notification" hidden><x-action-icon name="close"/></button></div>
    @endif
    @if($errors->any())
    <div class="toast toast-error" data-flash-toast role="alert"><i class="toast-icon" aria-hidden="true"><x-action-icon name="shield"/></i><span>Please check the form. {{ $errors->first() }}</span><button type="button" data-toast-dismiss aria-label="Dismiss notification" hidden><x-action-icon name="close"/></button></div>
    @endif
</section>
<dialog class="game-result" data-game-result aria-labelledby="game-result-title" aria-describedby="game-result-message">
    <div class="result-confetti" data-result-confetti aria-hidden="true"></div>
    <x-kody-art name="celebration" class="result-mascot" size="96" data-result-art data-celebration="{{ asset(config('branding.assets.celebration')) }}" data-thinking="{{ asset(config('branding.assets.thinking')) }}"/><p class="overline" data-result-saved></p>
    <h2 id="game-result-title" data-result-title>Your result</h2><p id="game-result-message" data-result-message></p>
    <div class="result-stats" data-result-stats hidden></div>
    <div data-result-reactions hidden></div>
    <div class="result-actions"><a class="button button-play" data-result-next hidden>Next lesson</a><button type="button" class="button button-secondary" data-result-return><x-action-icon name="refresh"/> Return to lesson</button></div>
</dialog>
