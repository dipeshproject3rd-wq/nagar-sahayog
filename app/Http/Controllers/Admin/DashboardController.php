<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $statusCounts = DB::table('complaints')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.dashboard', [
            'statusCounts' => $statusCounts,
            'categories' => Category::query()
                ->withCount(['complaints as open_count' => fn ($query) => $query->open()])
                ->ordered()
                ->get(),
            'unassignedCount' => Complaint::query()->open()->whereNull('assigned_to')->count(),
            'flaggedCount' => Complaint::query()->open()->whereNotNull('suspected_duplicate_of')->count(),
            'myOpen' => Complaint::query()
                ->open()
                ->where('assigned_to', $request->user()->id)
                ->with('category')
                ->latest()
                ->limit(10)
                ->get(),
            'recent' => Complaint::query()
                ->with(['category', 'assignee'])
                ->withCount('supporters')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }
}
