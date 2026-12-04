@extends('layouts.account')
@section('title', 'Content Validator Reviews — Kody')
@section('shell-class', 'account-shell-wide')
@section('content')
<p class="overline">ADMINISTRATOR GOVERNANCE</p>
<h1>Content Validator applications</h1>
<p class="intro">Approve or revoke Verified Instructors applying to peer-review pending modules, courses, and challenges for +{{ \App\Services\Account\ContentValidators::REVIEW_REWARD_KB }} KodeBits per completed review.</p>

@include('layouts.form-errors')

@forelse($applications as $item)
    <article class="lesson-note">
        <h2>{{ $item->username }} · {{ $item->status }}</h2>
        <p class="field-hint">Published at submission: {{ $item->published_modules_count }} modules · {{ $item->published_courses_count }} courses · Version {{ $item->record_version }}</p>
        <p>{{ $item->motivation }}</p>
        @if($item->review_notes)<p class="field-hint">Last review note: {{ $item->review_notes }}</p>@endif
        <form class="account-form" method="post" action="{{ route('validator.reviews.decide', $item->id) }}">
            @csrf
            <input type="hidden" name="record_version" value="{{ $item->record_version }}">
            <label>Decision
                <select name="decision" required>
                    <option value="">Choose</option>
                    <option value="Approved">Approve as Content Validator</option>
                    <option value="Rejected">Reject application</option>
                    <option value="Revoked">Revoke Content Validator status</option>
                </select>
            </label>
            <label>Review notes (required for reject or revoke)
                <textarea name="review_notes" rows="2" maxlength="500">{{ old('review_notes') }}</textarea>
            </label>
            <label class="review-check"><input type="checkbox" name="confirmed" value="1" required> Confirm this Content Validator decision.</label>
            <button class="primary-button" type="submit">Save decision</button>
        </form>
    </article>
@empty
    <x-empty-state title="No Content Validator applications yet" description="Applications from qualified Verified Instructors will appear here for Administrator review."/>
@endforelse
<p class="secondary-link"><a href="{{ route('dashboard') }}">Back to dashboard</a></p>
@endsection
