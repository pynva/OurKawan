@extends('layouts.app')

@section('title', 'Tinjau '.$report->report_number)

@section('content')
<div class="admin-review-layout">
    <section class="review-main">
        <a class="back-link" href="{{ route('admin.dashboard') }}">← Kembali ke dashboard</a>
        <div class="section-heading review-heading"><div><span class="eyebrow">TINJAUAN LAPORAN · {{ $report->report_number }}</span><h1>{{ $report->title }}</h1></div><span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] }}</span></div>
        <div class="dashboard-card">
            @if ($report->photo_path)<img class="detail-image review-image" src="{{ route('media.show', ['path' => $report->photo_path]) }}" alt="Dokumentasi laporan {{ $report->title }}">@endif
            <div class="review-description"><span class="category-tag">{{ $report->category->name }}</span><p>{{ $report->description }}</p><div class="report-location">⌖ {{ $report->address }}</div>
                @if ($report->latitude && $report->longitude)<a class="map-link" href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank" rel="noopener noreferrer">Koordinat {{ $report->latitude }}, {{ $report->longitude }} ↗</a>@endif
                <div class="reporter-private">Data pelapor untuk admin: <strong>{{ $report->user->name }}</strong> · {{ $report->user->email }}</div>
            </div>
        </div>
        <div class="dashboard-card ai-review-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">HASIL ANALISIS</span><h2>Analisis AI</h2></div><span class="ai-chip">Belum tersedia</span></div>
            <p class="dashboard-explainer">{{ $report->ai_analysis_message ?? 'AI belum terhubung. Tidak ada klasifikasi, deteksi duplikasi, urgensi, atau rekomendasi prioritas yang dihasilkan.' }}</p>
            <div class="ai-result-grid">
                <div><span>Klasifikasi</span><strong>{{ $report->ai_classification ?? 'Belum dianalisis' }}</strong></div>
                <div><span>Duplikasi</span><strong>{{ $report->possibleDuplicate?->report_number ?? 'Belum dianalisis' }}</strong></div>
                <div><span>Rekomendasi instansi</span><strong>{{ $report->ai_agency_recommendation ?? 'Belum dianalisis' }}</strong></div>
                <div><span>Prioritas AI</span><strong>{{ $report->ai_priority_score !== null ? $report->ai_priority_score : 'Belum dianalisis' }}</strong></div>
            </div>
        </div>
        <section class="dashboard-card history-admin">
            <div class="dashboard-card-heading"><div><span class="eyebrow">RIWAYAT</span><h2>Perubahan dan audit</h2></div></div>
            @forelse ($report->statusHistory as $history)
                <div class="audit-row"><span class="audit-dot"></span><div><strong>{{ \App\Models\Report::STATUSES[$history->from_status] ?? 'Laporan baru' }} → {{ \App\Models\Report::STATUSES[$history->to_status] ?? $history->to_status }}</strong><p>{{ $history->notes ?: 'Tidak ada keterangan.' }}</p><time>{{ $history->created_at->translatedFormat('d M Y · H:i') }}</time></div></div>
            @empty<p class="empty-inline">Belum ada riwayat status.</p>@endforelse
            @foreach ($report->auditLogs as $audit)
                <div class="audit-row"><span class="audit-dot audit-dot-audit"></span><div><strong>{{ $audit->user->name }} · {{ $audit->action }}</strong><time>{{ $audit->created_at->translatedFormat('d M Y · H:i') }}</time><details><summary>Lihat perubahan</summary><pre>{{ json_encode(['sebelum' => $audit->old_values, 'sesudah' => $audit->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></div></div>
            @endforeach
        </section>
    </section>
    <aside class="review-aside">
        <form class="dashboard-card review-form" method="POST" action="{{ route('admin.reports.update', $report) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <span class="eyebrow">TINDAKAN ADMIN</span><h2>Verifikasi & tindak lanjut</h2>

            {{-- DIUBAH: field status dipindahkan ke atas agar alur ubah proses lebih jelas --}}
            <div class="form-field">
                <label for="status">Status proses laporan</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\Report::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $report->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <label class="checkbox-label verify-check">
                <input type="checkbox" name="verified" value="1" @checked(old('verified', (bool) $report->verified_at))>
                Saya telah memverifikasi laporan ini
            </label>
            {{-- DITAMBAH: tampilkan error validasi jika lupa verifikasi saat mengubah status --}}
            @error('verified')<span class="field-error">{{ $message }}</span>@enderror

            <div class="form-field">
                <label for="category_id">Kategori terverifikasi</label>
                <select id="category_id" name="category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $report->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="assigned_agency">Instansi penanggung jawab</label>
                <input id="assigned_agency" name="assigned_agency" value="{{ old('assigned_agency', $report->assigned_agency) }}" maxlength="160" placeholder="Wajib diisi saat proses / selesai"> {{-- DIUBAH: placeholder --}}
                @error('assigned_agency')<span class="field-error">{{ $message }}</span>@enderror {{-- DITAMBAH --}}
            </div>

            <div class="form-field">
                <label for="urgency">Urgensi (penilaian admin)</label>
                <select id="urgency" name="urgency">
                    <option value="">Belum ditentukan</option>
                    @foreach (\App\Models\Report::URGENCIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('urgency', $report->urgency) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-field">
                <label for="urgency_reason">Alasan urgensi</label>
                <textarea id="urgency_reason" name="urgency_reason" rows="3" placeholder="Jelaskan dampak atau potensi bahaya">{{ old('urgency_reason', $report->urgency_reason) }}</textarea>
                @error('urgency_reason')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="notes">Keterangan tindak lanjut</label>
                <textarea id="notes" name="notes" rows="4" placeholder="Informasi progres yang akan terlihat oleh publik">{{ old('notes') }}</textarea>
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="rejected_reason">Alasan penolakan</label>
                <textarea id="rejected_reason" name="rejected_reason" rows="3" placeholder="Wajib diisi jika status ditolak">{{ old('rejected_reason', $report->rejected_reason) }}</textarea>
                @error('rejected_reason')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-field">
                <label for="evidence">Dokumentasi tindak lanjut (opsional)</label>
                <input id="evidence" name="evidence" type="file" accept="image/jpeg,image/png,image/webp">
                <span class="field-hint">JPG, PNG, WEBP · Maks. 5 MB</span>
                @error('evidence')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <button class="button button-primary button-wide" type="submit">Simpan pembaruan <span aria-hidden="true">→</span></button>
            <p class="admin-form-note">Setiap perubahan dicatat dalam audit trail. Status Selesai memerlukan keterangan atau foto bukti.</p>
        </form>
    </aside>
</div>
@endsection
