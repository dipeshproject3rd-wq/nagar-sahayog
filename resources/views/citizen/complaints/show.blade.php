<x-layouts.app :title="$complaint->reference">
    @push('head')
        @vite('resources/js/location-map.js')
    @endpush

    <a href="{{ route('citizen.complaints.index') }}" class="text-sm text-teal-700 hover:underline">← My complaints</a>

    <div class="mt-2 mb-6 flex flex-wrap items-center gap-3">
        <h1 class="page-title">{{ $complaint->reference }}</h1>
        <x-status-badge :status="$complaint->status" />
    </div>

    @if ($complaint->duplicateOf)
        <div class="alert-info mb-6">
            The municipality merged this report into complaint
            <a class="font-semibold underline" href="{{ route('citizen.complaints.show', $complaint->duplicateOf) }}">{{ $complaint->duplicateOf->reference }}</a>,
            which is about the same problem. You can follow that complaint instead.
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card space-y-4">
                @foreach ($complaint->images as $image)
                    <img src="{{ $image->displayUrl() }}" alt="Complaint photo" class="max-h-[28rem] w-full rounded-lg bg-slate-100 object-contain">
                @endforeach

                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Category</dt><dd class="font-medium">{{ $complaint->category->name }}</dd></div>
                    <div><dt class="text-slate-500">Reported</dt><dd class="font-medium">{{ $complaint->created_at->format('d M Y, h:i A') }}</dd></div>
                    <div><dt class="text-slate-500">Ward</dt><dd class="font-medium">{{ $complaint->ward_no ? 'Ward '.$complaint->ward_no : 'Not given' }}</dd></div>
                    <div><dt class="text-slate-500">Landmark</dt><dd class="font-medium">{{ $complaint->landmark ?: 'Not given' }}</dd></div>
                    <div><dt class="text-slate-500">People who reported it</dt><dd class="font-medium">{{ $complaint->supporters_count + 1 }}</dd></div>
                    <div><dt class="text-slate-500">Location found by</dt><dd class="font-medium">{{ $complaint->location_source->label() }}</dd></div>
                </dl>

                <div>
                    <h2 class="text-sm text-slate-500">Description</h2>
                    <p class="mt-1 whitespace-pre-line">{{ $complaint->description }}</p>
                </div>
            </section>

            <section class="card">
                <h2 class="section-title mb-3">Location</h2>
                <div class="h-72 w-full rounded-lg border border-slate-200"
                     data-location-map="{{ json_encode(\App\Support\MapConfig::forClient(['lat' => $complaint->latitude, 'lng' => $complaint->longitude, 'zoom' => 17])) }}"></div>
            </section>
        </div>

        <aside class="card h-fit">
            <h2 class="section-title mb-4">Progress</h2>
            <ol class="space-y-4 border-l-2 border-slate-200 pl-4">
                @foreach ($complaint->statusLogs as $log)
                    <li>
                        <p class="text-sm font-semibold">{{ $log->to_status->label() }}</p>
                        <p class="text-xs text-slate-500">{{ $log->created_at->format('d M Y, h:i A') }}</p>
                        @if ($log->note)
                            <p class="mt-1 text-sm text-slate-700">{{ $log->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</x-layouts.app>