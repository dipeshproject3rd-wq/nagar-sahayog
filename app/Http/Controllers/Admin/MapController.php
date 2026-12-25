<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplaintStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use App\Support\MapConfig;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    public function index(): View
    {
        return view('admin.map', [
            'mapConfig' => MapConfig::forClient(),
            'categories' => Category::query()->ordered()->get(['id', 'name']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:20'], // "open", "all" or a status value
            'category_id' => ['nullable', 'integer'],
        ]);

        $status = $filters['status'] ?? 'open';

        $complaints = Complaint::query()
            ->with('category:id,name')
            ->when($status === 'open', fn (Builder $q) => $q->open())
            ->when(ComplaintStatus::tryFrom($status), fn (Builder $q, ComplaintStatus $s) => $q->where('status', $s->value))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->latest()
            ->limit(2000)
            ->get(['id', 'reference', 'category_id', 'status', 'latitude', 'longitude', 'created_at']);

        return response()->json([
            'complaints' => $complaints->map(fn (Complaint $complaint) => [
                'reference' => $complaint->reference,
                'category' => $complaint->category->name,
                'status_label' => $complaint->status->label(),
                'color' => $complaint->status->mapColor(),
                'lat' => $complaint->latitude,
                'lng' => $complaint->longitude,
                'reported' => $complaint->created_at->format('d M Y'),
                'url' => route('admin.complaints.show', $complaint),
            ])->values(),
        ]);
    }
}
