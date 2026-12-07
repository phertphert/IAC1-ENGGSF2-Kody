@php
    $briefing = app(\App\Services\Games\LessonBriefings::class)->for($game);
    $parSeconds = (int) ($briefing['par_seconds'] ?? 90);
    $isQuizBriefing = ($game['template'] ?? '') === 'choice-quiz';
@endphp
<section class="lesson-briefing" aria-label="Activity briefing">
    <div class="briefing-top-grid">
        <div class="activity-goal">
            <span class="briefing-badge">Goal</span>
            <p tabindex="0">{{ $briefing['task'] }}</p>
        </div>
        @unless($isQuizBriefing)
            <div class="game-timer-hud" data-game-timer data-par-seconds="{{ $parSeconds }}" role="timer" aria-live="off" aria-label="Speed bonus timer">
                <span class="briefing-badge timer-badge">Speed Bonus</span>
                <strong class="timer-clock" data-timer-clock>{{ sprintf('%d:%02d', intdiv($parSeconds, 60), $parSeconds % 60) }}</strong>
                <span class="timer-tier" data-timer-tier>Fast clear: +25% XP</span>
                <span class="timer-focus-tag" data-timer-focus hidden></span>
                <span class="timer-progress" aria-hidden="true"><span data-timer-bar></span></span>
            </div>
        @endunless
    </div>
    @if(!empty($briefing['teaches']) || !empty($briefing['steps']))
        <details class="briefing-guide">
            <summary>Concept &amp; how to play</summary>
            <div class="briefing-guide-body">
                @if(!empty($briefing['teaches']))
                    <div class="briefing-concept">
                        <strong>What this game teaches you</strong>
                        <p>{{ $briefing['teaches'] }}</p>
                    </div>
                @endif
                @if(!empty($briefing['steps']))
                    <ol class="briefing-steps" aria-label="How to play">
                        @foreach($briefing['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </details>
    @endif
</section>
