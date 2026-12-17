<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Report::query()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $urgencyCounts = Report::query()
            ->whereNotNull('urgency')
            ->selectRaw('urgency, COUNT(*) as count')
            ->groupBy('urgency')
            ->pluck('count', 'urgency');

        $performance = Report::query()
            ->whereNotNull('assigned_agency')
            ->selectRaw(
                'assigned_agency, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_count, SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as active_count',
                ['completed', 'dispatched', 'coordinating', 'in_progress'],
            )
            ->groupBy('assigned_agency')
            ->orderByDesc('total')
            ->get();

        $averageCompletionHours = ReportStatusHistory::query()
            ->where('to_status', 'completed')
            ->with('report')
            ->get()
            ->filter(fn (ReportStatusHistory $history): bool => filled($history->report?->assigned_agency))
            ->groupBy(fn (ReportStatusHistory $history): string => $history->report->assigned_agency)
            ->map(fn ($histories): float => round($histories->avg(
                fn (ReportStatusHistory $history): float => (float) $history->report->created_at->diffInHours($history->created_at),
            ), 1));

        $topCategories = Category::query()
            ->withCount('reports')
            ->orderByDesc('reports_count')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'totalReports' => Report::query()->count(),
            'pendingCount' => $statusCounts['pending'] ?? 0,
            'activeCount' => $statusCounts->only(['dispatched', 'coordinating', 'in_progress'])->sum(),
            'completedCount' => $statusCounts['completed'] ?? 0,
            'statusCounts' => $statusCounts,
            'urgencyCounts' => $urgencyCounts,
            'topCategories' => $topCategories,
            'performance' => $performance,
            'averageCompletionHours' => $averageCompletionHours,
            'oldestOpenReports' => Report::query()
                ->with('category')
                ->whereIn('status', ['pending', 'dispatched', 'coordinating', 'in_progress'])
                ->oldest()
                ->limit(8)
                ->get(),
            'priorityReports' => Report::query()
                ->with('category')
                ->whereIn('status', ['pending', 'dispatched', 'coordinating', 'in_progress'])
                ->orderByDesc('ai_priority_score')
                ->latest()
                ->limit(8)
                ->get(), 
            'recentReports' => Report::query()
                ->with(['category', 'user'])
                ->where('status', 'pending')
                ->latest()
                ->limit(8)
                ->get(),
            'recentAudits' => AdminAuditLog::query()
                ->with(['user', 'report'])
                ->latest('created_at')
                ->limit(6)
                ->get(),
            'criticalCount' => $urgencyCounts['critical'] ?? 0,
        ]);
    }
}
