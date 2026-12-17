<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Report;
use App\Services\AiComplaintAnalyzer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $query = Report::query()->with('category')->latest();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(array_keys(Report::STATUSES))],
        ]);

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%')
                    ->orWhere('report_number', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return view('reports.index', [
            'reports' => $query->paginate(10)->withQueryString(),
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => (string) ($filters['category'] ?? ''),
            'selectedStatus' => $filters['status'] ?? '',
            'stats' => [
                'total' => Report::query()->count(),
                'inProgress' => Report::query()->whereIn('status', ['dispatched', 'coordinating', 'in_progress'])->count(),
                'completed' => Report::query()->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('reports.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AiComplaintAnalyzer $analyzer): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photoPath = $request->file('photo')?->store('reports', 'public');
        $category = Category::query()->find($validated['category_id']);
        $aiResult = $analyzer->analyze($validated, $category);

        $report = Report::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'photo_path' => $photoPath,
            'status' => 'pending',

            'ai_analysis_status' => $aiResult['ai_analysis_status'],
            'ai_analysis_message' => $aiResult['ai_analysis_message'],
            'ai_classification' => $aiResult['ai_classification'],
            'ai_duplicate_report_id' => $aiResult['ai_duplicate_report_id'],
            'ai_agency_recommendation' => $aiResult['ai_agency_recommendation'],
            'ai_priority_score' => $aiResult['ai_priority_score'],
            'ai_priority_reason' => $aiResult['ai_priority_reason'],
        ]);

        $report->statusHistory()->create([
            'changed_by' => null,
            'from_status' => null,
            'to_status' => 'pending',
            'notes' => 'Laporan diterima dan menunggu verifikasi.',
        ]);

        return redirect()
            ->route('reports.show', ['report' => $report->report_number])
            ->with('status', 'Laporan berhasil dikirim. Simpan nomor laporan Anda untuk pelacakan.');
    }

    public function show(Report $report): View
    {
        $report->load(['category', 'statusHistory', 'discussions.user']);

        return view('reports.show', compact('report'));
    }

    public function storeDiscussion(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $report->discussions()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Tanggapan diskusi berhasil dipublikasikan.');
    }

}
