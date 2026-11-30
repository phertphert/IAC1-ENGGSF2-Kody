<form class="account-form" method="post" enctype="multipart/form-data" action="{{ route('creator-profile.credentials.store') }}">
    @csrf
    <input type="hidden" name="record_version" value="{{ old('record_version', $instructorApplication?->record_version ?? 0) }}">
    <div class="form-row">
        <label>Institution
            <input name="institution_name" value="{{ old('institution_name', $instructorApplication?->institution_name) }}" maxlength="100" required placeholder="School, university, or organization">
        </label>
        <label>Specialization
            <input name="specialization" value="{{ old('specialization', $instructorApplication?->specialization) }}" maxlength="100" required placeholder="e.g. Computer Science, Web Development">
        </label>
    </div>
    <label>Supporting teaching credentials
        <input
            type="file"
            name="credential_document"
            accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png"
            data-file-constraints
            data-max-bytes="{{ $credMaxKb * 1024 }}"
            data-max-files="1"
            data-allowed-types="application/pdf,image/jpeg,image/png"
            data-allowed-extensions="pdf,jpg,jpeg,png"
            required
        >
        <small class="file-constraints-note">
            Accepted formats: <strong>PDF, JPEG, or PNG</strong> · Maximum size: <strong>{{ number_format($credMaxKb / 1024, 1) }} MB</strong> · Stored privately for authorized Moderators and Administrators only.
            <a class="quiet-link" href="{{ route('help.instructor-guidelines') }}">Read document guidelines &amp; privacy transparency</a>
        </small>
    </label>
    <p class="file-constraint-feedback" data-file-feedback="credential_document" role="status" aria-live="polite" hidden></p>
    <label class="review-check">
        <input type="checkbox" name="confirmed" value="1" required>
        I confirm these private credentials are ready for staff review.
    </label>
    <button class="primary-button">{{ $buttonLabel }}</button>
</form>
