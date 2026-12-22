<x-layouts.app title="Report a problem">
    @push('head')
        @vite('resources/js/complaint-form.js')
    @endpush

    <h1 class="page-title">Report a problem</h1>
    <p class="mt-1 text-sm text-slate-500">Three short steps. Fields marked * are required.</p>

    @if ($errors->any())
        <div class="alert-error mt-4">Please fix the problems highlighted below.</div>
    @endif

    <form id="complaint-form" method="POST" action="{{ route('citizen.complaints.store') }}" class="mt-6 space-y-6"
          data-upload-url="{{ route('citizen.complaints.uploads.store') }}"
          data-duplicate-url="{{ route('citizen.complaints.duplicates.check') }}"
          data-map="{{ json_encode($mapConfig) }}"
          data-max-upload-kb="{{ $maxUploadKb }}">
        @csrf
        <input type="hidden" name="upload_token" value="{{ $errors->has('upload_token') ? '' : old('upload_token') }}">
        <input type="hidden" name="latitude" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" value="{{ old('longitude') }}">
        <input type="hidden" name="location_source" value="{{ old('location_source') }}">

        <section class="card space-y-4">
            <h2 class="section-title">1. What is the problem?</h2>
            <div>
                <label for="category_id" class="label">Category *</label>
                <select id="category_id" name="category_id" required class="input">
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                                data-checks-duplicates="{{ $category->checks_duplicates ? '1' : '0' }}"
                                @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="description" class="label">Description *</label>
                <textarea id="description" name="description" rows="4" required minlength="10" maxlength="2000"
                          class="input" placeholder="What is wrong, and how serious is it?">{{ old('description') }}</textarea>
                @error('description') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ward_no" class="label">Ward number</label>
                    <select id="ward_no" name="ward_no" class="input">
                        <option value="">Not sure</option>
                        @for ($ward = 1; $ward <= $wardCount; $ward++)
                            <option value="{{ $ward }}" @selected((string) old('ward_no') === (string) $ward)>Ward {{ $ward }}</option>
                        @endfor
                    </select>
                    @error('ward_no') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="landmark" class="label">Nearby landmark</label>
                    <input id="landmark" name="landmark" type="text" maxlength="255" value="{{ old('landmark') }}"
                           class="input" placeholder="e.g. opposite the school gate">
                    @error('landmark') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="card space-y-3">
            <h2 class="section-title">2. Photo *</h2>
            {{-- No "name" attribute: the photo is sent separately by JavaScript, not with this form. --}}
            <input id="photo" type="file" accept="image/jpeg,image/png,image/webp"
                   class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-4 file:py-2 file:font-semibold file:text-teal-800 hover:file:bg-teal-100">
            <p class="hint">JPG, PNG or WebP, up to {{ intdiv($maxUploadKb, 1024) }} MB. A photo taken at the spot works best.</p>
            <p id="photo-status" class="text-sm text-slate-600" aria-live="polite"></p>
            @error('upload_token') <p class="field-error">{{ $message }}</p> @enderror
            @error('photo') <p class="field-error">{{ $message }}</p> @enderror
            <img id="photo-preview" alt="Selected photo" class="hidden max-h-72 rounded-lg border border-slate-200">
        </section>

        <section class="card space-y-3">
            <h2 class="section-title">3. Location *</h2>
            <p id="location-status" class="text-sm text-slate-600" aria-live="polite">
                Add a photo first. We will try to read the location from it.
            </p>
            <button type="button" id="use-my-location" class="btn-secondary">Use my current location</button>
            <div id="location-map" class="h-80 w-full rounded-lg border border-slate-200"></div>
            <p class="hint">Tap the map or drag the pin to the exact spot of the problem.</p>
            @error('latitude') <p class="field-error">{{ $message }}</p> @enderror
            @error('longitude') <p class="field-error">{{ $message }}</p> @enderror
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" id="submit-complaint" class="btn-primary">Submit complaint</button>
            <p id="form-error" class="field-error hidden" role="alert"></p>
        </div>
    </form>

    <dialog id="duplicate-dialog" class="m-auto max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl p-0 backdrop:bg-slate-900/50">
        <div class="space-y-4 p-6">
            <h2 class="section-title">Has this already been reported?</h2>
            <p class="text-sm text-slate-600">
                We found similar photos reported close to this place. If one of them shows the same problem, choose it:
                the municipality will see that more people are affected, and you can follow its progress.
            </p>
            <ul id="duplicate-list" class="space-y-3"></ul>
            <p id="duplicate-error" class="field-error hidden" role="alert"></p>
            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" id="duplicate-cancel" class="btn-secondary">Go back</button>
                <button type="button" id="duplicate-different" class="btn-primary">No, mine is different. Submit it.</button>
            </div>
        </div>
    </dialog>
</x-layouts.app>