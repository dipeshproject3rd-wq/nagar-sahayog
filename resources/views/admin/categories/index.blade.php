<x-layouts.app title="Categories">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="page-title">Categories</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn-primary">+ New category</a>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Name</th>
                    <th>Duplicate check</th>
                    <th>Active</th>
                    <th>Complaints</th>
                    <th></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->sort_order }}</td>
                        <td>
                            <p class="font-medium">{{ $category->name }}</p>
                            <p class="text-xs text-slate-500">{{ $category->description }}</p>
                        </td>
                        <td>{{ $category->checks_duplicates ? 'Yes' : 'No' }}</td>
                        <td>{{ $category->is_active ? 'Yes' : 'No' }}</td>
                        <td>{{ $category->complaints_count }}</td>
                        <td class="text-right"><a href="{{ route('admin.categories.edit', $category) }}" class="text-teal-700 hover:underline">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>