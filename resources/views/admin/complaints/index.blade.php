<x-layouts.app title="Complaints">
    <h1 class="page-title mb-4">Complaints</h1>

    <form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label for="q" class="label">Reference</label>
            <input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="NS-2026-…">
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Any</option>
                @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category_id" class="label">Category</label>
            <select id="category_id" name="category_id" class="input">
                <option value="">Any</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ward_no" class="label">Ward</label>
            <select id="ward_no" name="ward_no" class="input">
                <option value="">Any</option>
                @for ($ward = 1; $ward <= $wardCount; $ward++)
                    <option value="{{ $ward }}" @selected((string) request('ward_no') === (string) $ward)>Ward {{ $ward }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label for="assigned" class="label">Assigned to</label>
            <select id="assigned" name="assigned" class="input">
                <option value="">Anyone</option>
                <option value="me" @selected(request('assigned') === 'me')>Me</option>
                <option value="none" @selected(request('assigned') === 'none')>Nobody</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected((string) request('assigned') === (string) $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-col justify-end gap-2 text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="open" value="1" @checked(request()->boolean('open'))> Open only</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="flagged" value="1" @checked(request()->boolean('flagged'))> Possible duplicates</label>
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
            <button type="submit" class="btn-primary">Filter</button>
            <a href="{{ route('admin.complaints.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    @include('admin.complaints._table', ['complaints' => $complaints])

    <div class="mt-4">{{ $complaints->links() }}</div>
</x-layouts.app>