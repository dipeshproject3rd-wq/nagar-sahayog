<x-layouts.app title="Dashboard">
    <h1 class="page-title mb-6">Dashboard</h1>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach (\App\Enums\ComplaintStatus::cases() as $status)
            <a href="{{ route('admin.complaints.index', ['status' => $status->value]) }}" class="stat transition hover:shadow-md">
                <p class="text-sm text-slate-500">{{ $status->label() }}</p>
                <p class="mt-1 text-3xl font-semibold">{{ $statusCounts[$status->value] ?? 0 }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('admin.complaints.index', ['assigned' => 'none', 'open' => 1]) }}" class="alert-info block hover:underline">
            {{ $unassignedCount }} open complaint(s) are not assigned to anyone.
        </a>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.duplicates.index') }}" class="alert-info block hover:underline">
                {{ $flaggedCount }} suspected duplicate(s) are waiting for review.
            </a>
        @endif
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <h2 class="section-title mb-3">Open complaints by category</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($categories as $category)
                    <li class="flex justify-between py-2">
                        <a href="{{ route('admin.complaints.index', ['category_id' => $category->id, 'open' => 1]) }}" class="hover:underline">{{ $category->name }}</a>
                        <span class="font-semibold">{{ $category->open_count }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card">
            <h2 class="section-title mb-3">Assigned to me</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($myOpen as $complaint)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('admin.complaints.show', $complaint) }}" class="font-medium text-teal-700 hover:underline">
                            {{ $complaint->reference }} · {{ $complaint->category->name }}
                        </a>
                        <x-status-badge :status="$complaint->status" />
                    </li>
                @empty
                    <li class="py-2 text-slate-500">Nothing is assigned to you right now.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-6">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="section-title">Latest complaints</h2>
            <a href="{{ route('admin.complaints.index') }}" class="text-sm text-teal-700 hover:underline">See all →</a>
        </div>
        @include('admin.complaints._table', ['complaints' => $recent])
    </section>
</x-layouts.app>