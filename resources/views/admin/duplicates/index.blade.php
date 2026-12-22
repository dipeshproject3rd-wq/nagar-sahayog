<x-layouts.app title="Suspected duplicates">
    <h1 class="page-title">Suspected duplicates</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500">
        These citizens said their problem was different, but the photo and location are very close to an open complaint.
        <strong>Merge</strong> closes the new report and adds its reporter to the original.
        <strong>Not a duplicate</strong> keeps both.
    </p>

    @forelse ($complaints as $complaint)
        @php($original = $complaint->suspectedDuplicateOf)
        <section class="card mb-4">
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([['New report', $complaint], ['Existing complaint', $original]] as [$label, $item])
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $label }}</p>
                        <a href="{{ route('admin.complaints.show', $item) }}" class="font-semibold text-teal-700 hover:underline">{{ $item->reference }}</a>
                        <x-status-badge :status="$item->status" class="ml-1" />
                        @if ($image = $item->images->first())
                            <img src="{{ $image->displayUrl() }}" alt="Photo of {{ $item->reference }}" class="mt-2 h-56 w-full rounded-lg bg-slate-100 object-cover">
                        @endif
                        <p class="mt-2 line-clamp-3 text-sm">{{ $item->description }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $item->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                <p class="text-sm text-slate-600">
                    Photo difference: <strong>{{ $complaint->suspected_duplicate_distance }}</strong> bits ·
                    Distance: <strong>{{ round(\App\Support\Geo::distanceMeters($complaint->latitude, $complaint->longitude, $original->latitude, $original->longitude)) }} m</strong>
                </p>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.duplicates.dismiss', $complaint) }}">
                        @csrf
                        <button type="submit" class="btn-secondary">Not a duplicate</button>
                    </form>
                    <form method="POST" action="{{ route('admin.duplicates.merge', $complaint) }}"
                          onsubmit="return confirm('Merge {{ $complaint->reference }} into {{ $original->reference }}?')">
                        @csrf
                        <button type="submit" class="btn-primary">Merge</button>
                    </form>
                </div>
            </div>
        </section>
    @empty
        <div class="card text-center text-slate-500">No suspected duplicates. 🎉</div>
    @endforelse

    <div class="mt-4">{{ $complaints->links() }}</div>
</x-layouts.app>