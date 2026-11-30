@extends('layouts.account')
@section('title', 'Get started with the Tower | Kody')
@section('shell-class', 'account-shell-wide')
@section('content')
    @php
        $levelGuides = [
            'beginner' => [
                'badge' => 'Starts at Floor 1 · 35 floors',
                'best_for' => 'New to programming or brushing up on step-by-step logic, variables, conditionals, and loops.',
                'sample' => 'kody.move_right() · if/else · simple loops',
            ],
            'intermediate' => [
                'badge' => 'Starts at Floor 26 · 35 floors',
                'best_for' => 'Comfortable writing small programs with loops, functions, arrays, strings, and stacks.',
                'sample' => 'swap(items, 1, 2) · stack.push() · debugging',
            ],
            'expert' => [
                'badge' => 'Starts at Floor 71 · 10 floors',
                'best_for' => 'Ready to reason about loop invariants, recursion, graphs, dynamic programming, and complexity.',
                'sample' => 'O(n log n) tradeoffs · DP states · edge cases',
            ],
        ];
        $activeGuide = $selected !== null ? ($levelGuides[$selected] ?? null) : null;
    @endphp

    <header class="onboarding-hero">
        <div class="onboarding-mascot" aria-hidden="true"><x-kody-art size="64"/></div>
        <div>
            <p class="overline">{{ $selected === null ? 'WELCOME TO KODY · STEP 1 OF 2' : 'WELCOME TO KODY · STEP 2 OF 2' }}</p>
            <h1>{{ $selected === null ? 'Choose your coding level' : 'How to play the Tower' }}</h1>
        </div>
    </header>

    <ol class="onboarding-progress" aria-label="Onboarding steps">
        <li class="{{ $selected === null ? 'is-current' : 'is-complete' }}">
            <span class="onboarding-step-num" aria-hidden="true">{{ $selected === null ? '1' : '✓' }}</span>
            <span>Choose coding level</span>
        </li>
        <li class="{{ $selected !== null ? 'is-current' : '' }}">
            <span class="onboarding-step-num" aria-hidden="true">2</span>
            <span>Quick Tower guide</span>
        </li>
    </ol>

    @if ($selected === null)
        <p class="intro">Hi <strong>{{ auth()->user()->username }}</strong> — pick the starting point that best matches how comfortable you feel with code today. There is no placement test, and you can switch tracks anytime without losing cleared floors.</p>
        <form action="{{ route('tower.proficiency') }}" method="post" class="account-form tower-onboarding-form">
            @csrf
            <fieldset>
                <legend>Which statement sounds most like you?</legend>
                @foreach ($tracks as $key => $track)
                    @php $guide = $levelGuides[$key] ?? ['badge' => '', 'best_for' => $track['description'], 'sample' => '']; @endphp
                    <label class="tower-onboarding-choice">
                        <input type="radio" name="proficiency" value="{{ $key }}" required @checked(old('proficiency') === $key)>
                        <span class="onboarding-choice-body">
                            <span class="onboarding-choice-head">
                                <strong>{{ ucfirst($key) }}</strong>
                                @if ($guide['badge'] !== '')
                                    <span class="onboarding-track-pill">{{ $guide['badge'] }}</span>
                                @endif
                            </span>
                            <small class="onboarding-choice-lead">{{ $guide['best_for'] }}</small>
                            <small class="onboarding-choice-desc">{{ $track['description'] }}</small>
                            @if ($guide['sample'] !== '')
                                <code class="onboarding-choice-sample">{{ $guide['sample'] }}</code>
                            @endif
                        </span>
                    </label>
                @endforeach
            </fieldset>
            <p class="field-hint">Not sure? Start with <strong>Beginner</strong> — you can jump to Intermediate or Expert from the Tower map whenever you want.</p>
            @include('layouts.form-errors')
            <button class="primary-button" type="submit">Continue to tutorial</button>
        </form>
    @else
        <div class="onboarding-selected-banner">
            <div>
                <p class="intro">Your starting track is <strong>{{ ucfirst($selected) }}</strong>@if($activeGuide) <span class="onboarding-track-pill">{{ $activeGuide['badge'] }}</span>@endif</p>
                <p class="field-hint">{{ $tracks[$selected]['description'] ?? '' }}</p>
            </div>
            <details class="onboarding-switch">
                <summary>Change level</summary>
                <form action="{{ route('tower.proficiency') }}" method="post" class="account-form tower-onboarding-form">
                    @csrf
                    <fieldset>
                        <legend>Pick a different starting level</legend>
                        @foreach ($tracks as $key => $track)
                            <label class="tower-onboarding-choice">
                                <input type="radio" name="proficiency" value="{{ $key }}" required @checked($selected === $key)>
                                <span class="onboarding-choice-body">
                                    <strong>{{ ucfirst($key) }}</strong>
                                    <small class="onboarding-choice-desc">{{ $levelGuides[$key]['best_for'] ?? $track['description'] }}</small>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    <button class="button button-secondary" type="submit">Update level</button>
                </form>
            </details>
        </div>

        <ol class="tower-onboarding-steps">
            <li>
                <strong>Pick your next open floor on the Tower map.</strong>
                <span>Floors unlock in order inside each track. Clearing a floor saves your progress and opens the next one.</span>
            </li>
            <li>
                <strong>Build short pseudocode and press Run.</strong>
                <span>Use the instruction buttons to preview each move — for example, <code>kody.move_right()</code> steps Kody one space right — then select <strong>Run</strong> to check your answer on the server.</span>
            </li>
            <li>
                <strong>Use feedback to iterate and explore more modes.</strong>
                <span>Every floor includes hints and a step-by-step preview. Whenever you want extra practice, open the <strong>Arcade</strong> for quick puzzles or <strong>Learn</strong> for guided courses and modules.</span>
            </li>
        </ol>

        <form action="{{ route('tower.onboarding.finish') }}" method="post" class="account-form">
            @csrf
            <button class="primary-button" type="submit">Open Tower map</button>
        </form>
    @endif
@endsection
