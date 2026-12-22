<x-layouts.app title="Complaint map">
    @push('head')
        @vite('resources/js/admin-map.js')
    @endpush

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="page-title">Complaint map</h1>

        <form id="map-filters" class="flex flex-wrap gap-3" onsubmit="return false">
            <div>
                <label for="map-status" class="label">Show</label>
                <select id="map-status" name="status" class="input">
                    <option value="open">Open complaints</option>
                    <option value="all">All complaints</option>
                    @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }} only</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="map-category" class="label">Category</label>
                <select id="map-category" name="category_id" class="input">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <div id="admin-map" class="h-[70vh] w-full rounded-xl border border-slate-200"
         data-map="{{ json_encode($mapConfig) }}"
         data-url="{{ route('admin.map.data') }}"></div>

    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-600">
        <span id="map-count"></span>
        @foreach (\App\Enums\ComplaintStatus::cases() as $status)
            <span class="flex items-center gap-1">
                <span class="inline-block h-3 w-3 rounded-full" style="background: {{ $status->mapColor() }}"></span>
                {{ $status->label() }}
            </span>
        @endforeach
    </div>
</x-layouts.app>