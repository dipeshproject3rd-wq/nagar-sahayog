<x-layouts.app :title="$complaint->reference">
    @push('head')
        @vite('resources/js/location-map.js')
    @endpush

    <a href="{{ route('admin.complaints.index') }}" class="text-sm text-teal-700 hover:underline">← All complaints</a>

    <div class="mt-2 mb-6 flex flex-wrap items-center gap-3">
        <h1 class="page-title">{{ $complaint->reference }}</h1>
        <x-status-badge :status="$complaint->status" />
        <span class="text-sm text-slate-500">{{ $complaint->category->name }}</span>
    </div>

    @if ($complaint->suspectedDuplicateOf)
        <div class="alert-info mb-6">
            Possible duplicate of
            <a href="{{ route('admin.complaints.show', $complaint->suspectedDuplicateOf) }}" class="font-semibold underline">{{ $complaint->suspectedDuplicateOf->reference }}</a>
            (photo difference: {{ $complaint->suspected_duplicate_distance }} bits).
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.duplicates.index') }}" class="underline">Review duplicates</a>
            @endif
        </div>
    @endif

    @if ($complaint->duplicateOf)
        <div class="alert-info mb-6">
            Merged into <a href="{{ route('admin.complaints.show', $complaint->duplicateOf) }}" class="font-semibold underline">{{ $complaint->duplicateOf->reference }}</a>.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card space-y-4">
                @foreach ($complaint->images as $image)
                    <img src="{{ $image->displayUrl() }}" alt="Complaint photo" class="max-h-[28rem] w-full rounded-lg bg-slate-100 object-contain">
                    <p class="text-xs text-slate-500">
                        {{ $image->width }}×{{ $image->height }} px
                        @if ($image->exif_latitude !== null)
                            · Photo GPS: {{ $image->exif_latitude }}, {{ $image->exif_longitude }}
                        @else
                            · Photo had no GPS
                        @endif
                        @if ($image->exif_taken_at) · Taken {{ $image->exif_taken_at->format('d M Y, h:i A') }} @endif
                    </p>
                @endforeach

                <div>
                    <h2 class="text-sm text-slate-500">Description</h2>
                    <p class="mt-1 whitespace-pre-line">{{ $complaint->description }}</p>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Reported by</dt><dd class="font-medium">{{ $complaint->user->name }}</dd></div>
                    <div><dt class="text-slate-500">Contact</dt><dd class="font-medium">{{ $complaint->user->phone }} · {{ $complaint->user->email }}</dd></div>
                    <div><dt class="text-slate-500">Reported on</dt><dd class="font-medium">{{ $complaint->created_at->format('d M Y, h:i A') }}</dd></div>
                    <div><dt class="text-slate-500">Ward / landmark</dt><dd class="font-medium">{{ $complaint->ward_no ? 'Ward '.$complaint->ward_no : 'Ward not given' }} · {{ $complaint->landmark ?: 'No landmark' }}</dd></div>
                    <div><dt class="text-slate-500">Coordinates</dt><dd class="font-medium">{{ $complaint->latitude }}, {{ $complaint->longitude }}</dd></div>
                    <div><dt class="text-slate-500">Location found by</dt><dd class="font-medium">{{ $complaint->location_source->label() }}</dd></div>
                </dl>
            </section>

            <section class="card">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="section-title">Location</h2>
                    <a class="text-sm text-teal-700 hover:underline" target="_blank" rel="noopener"
                       href="https://www.openstreetmap.org/?mlat={{ $complaint->latitude }}&mlon={{ $complaint->longitude }}#map=18/{{ $complaint->latitude }}/{{ $complaint->longitude }}">Open in OpenStreetMap</a>
                </div>
                <div class="h-72 w-full rounded-lg border border-slate-200"
                     data-location-map="{{ json_encode(\App\Support\MapConfig::forClient(['lat' => $complaint->latitude, 'lng' => $complaint->longitude, 'zoom' => 17])) }}"></div>
            </section>

            <section class="card">
                <h2 class="section-title mb-3">Also reported by ({{ $complaint->supporters->count() }})</h2>
                @forelse ($complaint->supporters as $supporter)
                    <p class="text-sm">{{ $supporter->name }} · {{ $supporter->phone }}</p>
                @empty
                    <p class="text-sm text-slate-500">Nobody else yet.</p>
                @endforelse

                @if ($complaint->mergedReports->isNotEmpty())
                    <h3 class="mt-4 text-sm font-semibold">Merged reports</h3>
                    @foreach ($complaint->mergedReports as $merged)
                        <a href="{{ route('admin.complaints.show', $merged) }}" class="mr-2 text-sm text-teal-700 hover:underline">{{ $merged->reference }}</a>
                    @endforeach
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            @if ($canUpdateStatus && count($nextStatuses) > 0)
                <section class="card">
                    <h2 class="section-title mb-3">Update status</h2>
                    <form method="POST" action="{{ route('admin.complaints.status', $complaint) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="input" required>
                            @foreach ($nextStatuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="field-error">{{ $message }}</p> @enderror
                        <textarea name="note" rows="3" class="input" maxlength="1000"
                                  placeholder="What was done? Required for Resolved and Rejected.">{{ old('note') }}</textarea>
                        <p class="hint">The citizen can read this note.</p>
                        @error('note') <p class="field-error">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary w-full">Save status</button>
                    </form>
                </section>
            @elseif (! $canUpdateStatus)
                <div class="alert-info">Only the assigned staff member or an administrator can change the status.</div>
            @endif

            @if ($staff->isNotEmpty())
                <section class="card">
                    <h2 class="section-title mb-3">Assignment</h2>
                    <form method="POST" action="{{ route('admin.complaints.assign', $complaint) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="assigned_to" class="input">
                            <option value="">Unassigned</option>
                            @foreach ($staff as $member)
                                <option value="{{ $member->id }}" @selected($complaint->assigned_to === $member->id)>{{ $member->name }} ({{ $member->role->label() }})</option>
                            @endforeach
                        </select>
                        @error('assigned_to') <p class="field-error">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-secondary w-full">Save assignment</button>
                    </form>
                </section>
            @else
                <div class="card text-sm">Assigned to: <strong>{{ $complaint->assignee?->name ?? 'Nobody' }}</strong></div>
            @endif

            <section class="card">
                <h2 class="section-title mb-4">Activity</h2>
                <ol class="space-y-4 border-l-2 border-slate-200 pl-4">
                    @foreach ($complaint->statusLogs as $log)
                        <li>
                            <p class="text-sm font-semibold">
                                @if ($log->from_status && $log->from_status !== $log->to_status)
                                    {{ $log->from_status->label() }} → {{ $log->to_status->label() }}
                                @else
                                    {{ $log->to_status->label() }}
                                @endif
                            </p>
                            <p class="text-xs text-slate-500">{{ $log->created_at->format('d M Y, h:i A') }} · {{ $log->user?->name ?? 'System' }}</p>
                            @if ($log->note)
                                <p class="mt-1 text-sm">{{ $log->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
</x-layouts.app>