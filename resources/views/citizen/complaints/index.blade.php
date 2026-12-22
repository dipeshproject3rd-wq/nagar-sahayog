<x-layouts.app title="My complaints">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="page-title">My complaints</h1>
        <a href="{{ route('citizen.complaints.create') }}" class="btn-primary">+ New complaint</a>
    </div>

    @if ($complaints->isEmpty())
        <div class="card text-center">
            <p class="text-slate-600">You have not reported any problems yet.</p>
            <a href="{{ route('citizen.complaints.create') }}" class="btn-primary mt-4">Report a problem</a>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($complaints as $complaint)
                <a href="{{ route('citizen.complaints.show', $complaint) }}" class="card block overflow-hidden p-0 transition hover:shadow-md">
                    @if ($image = $complaint->images->first())
                        <img src="{{ $image->displayUrl() }}" alt="Photo for {{ $complaint->reference }}" class="h-40 w-full object-cover" loading="lazy">
                    @endif
                    <div class="space-y-2 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-semibold">{{ $complaint->reference }}</span>
                            <x-status-badge :status="$complaint->status" />
                        </div>
                        <p class="text-sm text-slate-500">{{ $complaint->category->name }}</p>
                        <p class="line-clamp-2 text-sm">{{ $complaint->description }}</p>
                        <p class="text-xs text-slate-400">
                            {{ $complaint->created_at->format('d M Y') }}
                            @unless ($complaint->isOwnedBy(auth()->user())) · You are following this @endunless
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">{{ $complaints->links() }}</div>
    @endif
</x-layouts.app>