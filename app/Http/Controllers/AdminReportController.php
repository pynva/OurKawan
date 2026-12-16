<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function show(Report $report): View
    {
        $report->load(['category', 'user', 'statusHistory.changedBy', 'auditLogs.user']);

        return view('admin.reports.show', [
            'report' => $report,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'status' => ['required', Rule::in(array_keys(Report::STATUSES))],
            'urgency' => ['nullable', Rule::in(array_keys(Report::URGENCIES))],
            'urgency_reason' => ['nullable', 'required_with:urgency', 'string', 'max:2000'],
            'assigned_agency' => ['nullable', 'required_if:status,dispatched,coordinating,in_progress,completed', 'string', 'max:160'],
            'verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'rejected_reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:2000'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (
            $validated['status'] === 'completed'
            && blank($validated['notes'] ?? null)
            && ! $request->hasFile('evidence')
        ) {
            throw ValidationException::withMessages([
                'notes' => 'Tambahkan keterangan penyelesaian atau unggah foto bukti.',
            ]);
        }

        DB::transaction(function () use ($request, $report, $validated): void {
            $report = Report::query()->lockForUpdate()->findOrFail($report->id);
            $oldStatus = $report->status;

            if (
                $validated['status'] !== $oldStatus
                && blank($validated['notes'] ?? null)
                && $validated['status'] !== 'rejected'
                && ! ($validated['status'] === 'completed' && $request->hasFile('evidence'))
            ) {
                throw ValidationException::withMessages([
                    'notes' => 'Tambahkan keterangan untuk setiap perubahan status.',
                ]);
            }

            if (
                ! in_array($validated['status'], ['pending', 'rejected'], true)
                && ! $request->boolean('verified')
            ) {
                throw ValidationException::withMessages([
                    'verified' => 'Verifikasi laporan sebelum meneruskan penanganan.',
                ]);
            }

            $oldValues = $report->only([
                'category_id',
                'status',
                'urgency',
                'urgency_reason',
                'assigned_agency',
                'verified_at',
                'rejected_reason',
            ]);

            $urgency = $validated['urgency'] ?? null;
            $rejectedReason = $validated['status'] === 'rejected'
                ? ($validated['rejected_reason'] ?? null)
                : null;

            $report->category_id = $validated['category_id'];
            $report->status = $validated['status'];
            $report->urgency = $urgency;
            $report->urgency_reason = $urgency ? ($validated['urgency_reason'] ?? null) : null; 
            $report->assigned_agency = $validated['assigned_agency'] ?? null;
            $report->verified_at = $request->boolean('verified')
                ? ($report->verified_at ?? now())
                : null;
            $report->rejected_reason = $rejectedReason; 
            $report->save();

            $evidencePath = $request->file('evidence')?->store('report-evidence', 'public');
            $statusChanged = $oldStatus !== $report->status;

            if ($statusChanged || filled($validated['notes'] ?? null) || $evidencePath) {
                $report->statusHistory()->create([
                    'changed_by' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $report->status,
                    'notes' => $validated['notes'] ?? $report->rejected_reason,
                    'agency' => $report->assigned_agency,
                    'evidence_path' => $evidencePath,
                ]);
            }

            $newValues = $report->only(array_keys($oldValues));
            if ($oldValues !== $newValues || $statusChanged || filled($validated['notes'] ?? null) || $evidencePath) {
                AdminAuditLog::query()->create([
                    'user_id' => $request->user()->id,
                    'report_id' => $report->id,
                    'action' => 'report.updated',
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                ]);
            }
        });

        return redirect()
            ->route('admin.reports.show', ['report' => $report->id])
            ->with('status', 'Pembaruan laporan dan jejak audit berhasil disimpan.');
    }
}
