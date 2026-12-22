<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Reference</th>
                <th>Category</th>
                <th>Ward</th>
                <th>Status</th>
                <th>Assigned to</th>
                <th>Reports</th>
                <th>Reported</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($complaints as $complaint)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap">
                        <a href="{{ route('admin.complaints.show', $complaint) }}" class="font-semibold text-teal-700 hover:underline">{{ $complaint->reference }}</a>
                        @if ($complaint->suspected_duplicate_of)
                            <span class="badge ml-1 bg-purple-100 text-purple-800">Possible duplicate</span>
                        @endif
                    </td>
                    <td>{{ $complaint->category->name }}</td>
                    <td>{{ $complaint->ward_no ?? '–' }}</td>
                    <td><x-status-badge :status="$complaint->status" /></td>
                    <td>{{ $complaint->assignee?->name ?? 'Unassigned' }}</td>
                    <td>{{ ($complaint->supporters_count ?? 0) + 1 }}</td>
                    <td class="whitespace-nowrap text-slate-500">{{ $complaint->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-8 text-center text-slate-500">No complaints found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>