<div class="academic-form-grid">
    <div class="academic-field academic-field-full">
        <label for="name">Session name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $academicSession?->name) }}" maxlength="100" required autocomplete="off" aria-describedby="name-help">
        <p class="academic-help" id="name-help">Use the name format your school follows, such as 2026-27 or Term 1.</p>
        @error('name')
            <p class="academic-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="academic-field">
        <label for="start_date">Start date</label>
        <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $academicSession?->start_date?->format('Y-m-d')) }}" required>
        @error('start_date')
            <p class="academic-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="academic-field">
        <label for="end_date">End date</label>
        <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $academicSession?->end_date?->format('Y-m-d')) }}" required>
        @error('end_date')
            <p class="academic-error">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="academic-form-actions">
    <button class="button button-primary" type="submit">{{ $submitLabel }}</button>
    <a class="button button-secondary" href="{{ route('schools.academic-sessions.index', $school) }}">Cancel</a>
</div>
