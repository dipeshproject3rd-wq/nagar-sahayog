<x-layouts.app :title="$category->exists ? 'Edit category' : 'New category'">
    <h1 class="page-title mb-6">{{ $category->exists ? 'Edit category' : 'New category' }}</h1>

    <form method="POST"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
          class="card max-w-xl space-y-4">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="label">Name *</label>
            <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="100" class="input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="description" class="label">Description</label>
            <textarea id="description" name="description" rows="2" maxlength="500" class="input">{{ old('description', $category->description) }}</textarea>
            @error('description') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="sort_order" class="label">Display order *</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="1000" value="{{ old('sort_order', $category->sort_order) }}" required class="input">
            @error('sort_order') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="checks_duplicates" value="1" @checked(old('checks_duplicates', $category->checks_duplicates))>
            Check new photos for duplicates (use for potholes)
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))>
            Active (citizens can choose it)
        </label>

        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Save</button>
            <a href="{{ route('admin.categories.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-layouts.app>