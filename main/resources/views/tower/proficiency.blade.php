@if(auth()->user()?->account_role === \App\Enums\Role::Learner && request()->routeIs('tower.show'))
<button type="button" class="button button-secondary button-small" data-proficiency-open>Choose track</button>
<dialog class="proficiency-choice" data-proficiency-prompt aria-labelledby="proficiency-heading">
    <h2 id="proficiency-heading">Where would you like to start?</h2>
    <p>Pick the track that matches your current coding comfort. Switching tracks never deletes your cleared floors.</p>
    @include('layouts.form-errors')
    <form method="post" action="{{ route('tower.proficiency') }}">@csrf
        <fieldset><legend>Your coding experience</legend>
        @foreach([
            'beginner' => ['Beginner', 'Starts at Floor 1 · 35 floors', 'I am new to coding or still practicing variables, conditions, and loops.'],
            'intermediate' => ['Intermediate', 'Starts at Floor 26 · 35 floors', 'I can write small programs using loops, functions, strings, arrays, and stacks.'],
            'expert' => ['Expert', 'Starts at Floor 71 · 10 floors', 'I am comfortable with data structures, graph/DP reasoning, complexity, and edge cases.'],
        ] as $value => [$label, $meta, $description])
            <label><input type="radio" name="proficiency" value="{{ $value }}" required @checked(old('proficiency', auth()->user()->coding_proficiency ?? 'beginner') === $value)><span><b>{{ $label }}</b> <small class="onboarding-track-pill">{{ $meta }}</small><span>{{ $description }}</span></span></label>
        @endforeach
        </fieldset><button class="button button-play">Start my track</button>
    </form>
    <p class="field-hint">Your cleared levels stay saved across all tracks.</p>
<button type="button" class="button button-secondary" data-proficiency-close>Keep playing</button>
</dialog>
@endif
