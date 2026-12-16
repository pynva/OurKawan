@extends('layouts.app')

@section('title', 'Panel pemerintah')

@section('content')
<div class="admin-page">
    <div class="admin-heading"><div><span class="eyebrow">PUSAT PEMANTAUAN KOTA</span><h1>Ringkasan layanan</h1><p>Data laporan aktual untuk membantu tim menentukan tindak lanjut.</p></div><span class="admin-date">{{ now()->translatedFormat('l, d F Y') }}</span></div>

    <div class="kpi-grid">
        <div class="kpi-card"><span class="kpi-label">Total laporan</span><strong>{{ number_format($totalReports) }}</strong><span class="kpi-foot">Seluruh laporan masuk</span><span class="kpi-icon kpi-blue">▤</span></div>
        <div class="kpi-card"><span class="kpi-label">Menunggu verifikasi</span><strong>{{ number_format($pendingCount) }}</strong><span class="kpi-foot">Perlu ditinjau admin</span><span class="kpi-icon kpi-amber">◷</span></div>
        <div class="kpi-card"><span class="kpi-label">Sedang ditangani</span><strong>{{ number_format($activeCount) }}</strong><span class="kpi-foot">Disposisi, koordinasi, proses</span><span class="kpi-icon kpi-violet">↗</span></div>
        <div class="kpi-card"><span class="kpi-label">Selesai</span><strong>{{ number_format($completedCount) }}</strong><span class="kpi-foot">Tuntas ditindaklanjuti</span><span class="kpi-icon kpi-green">✓</span></div>
    </div>

    <div class="dashboard-grid">
        <section class="dashboard-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">KATEGORI TERBANYAK</span><h2>Keluhan warga</h2></div><span class="muted">Sesuai data laporan</span></div>
            @php($maxCategoryCount = max(1, (int) $topCategories->max('reports_count')))
            @forelse ($topCategories as $category)
                <div class="bar-row"><span>{{ $category->name }}</span><div class="bar-track"><span style="width: {{ ($category->reports_count / $maxCategoryCount) * 100 }}%"></span></div><strong>{{ $category->reports_count }}</strong></div>
            @empty
                <p class="empty-inline">Belum ada laporan untuk dihitung.</p>
            @endforelse
        </section>
        <section class="dashboard-card urgency-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">URGENSI TERVERIFIKASI</span><h2>Tingkat urgensi</h2></div></div>
            <p class="dashboard-explainer">Urgensi hanya muncul setelah ditinjau admin; AI belum terhubung.</p>
            <div class="urgency-grid">
                @foreach (\App\Models\Report::URGENCIES as $urgency => $label)
                    <div class="urgency-stat urgency-{{ $urgency }}"><span>{{ $label }}</span><strong>{{ number_format($urgencyCounts[$urgency] ?? 0) }}</strong></div>
                @endforeach
            </div>
            @if ($criticalCount > 0)<p class="alert-inline">Perlu perhatian: {{ $criticalCount }} laporan ditandai kritis oleh admin.</p>@endif
        </section>
    </div>

    <div class="dashboard-grid">
        <section class="dashboard-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">ANTREAN TINDAK LANJUT</span><h2>Laporan tertua yang masih terbuka</h2></div></div>
            @forelse ($oldestOpenReports as $report)
                <a class="queue-row" href="{{ route('admin.reports.show', $report) }}"><span class="queue-age">{{ $report->created_at->diffForHumans(null, true) }}</span><span class="queue-copy"><strong>{{ $report->title }}</strong><small>{{ $report->address }} · {{ $report->category->name }}</small></span><span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] }}</span></a>
            @empty
                <p class="empty-inline">Tidak ada laporan terbuka saat ini.</p>
            @endforelse
        </section>
        <section class="dashboard-card ai-dashboard-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">PENDUKUNG KEPUTUSAN</span><h2>Prioritas berbasis AI</h2></div><span class="ai-chip">✳ AI</span></div>
            <div class="ai-disabled">
                <span class="ai-spark">✳</span>
                <div><strong>Analisis AI belum dikonfigurasi</strong><p>Peringkat prioritas, deteksi duplikasi, dan rekomendasi instansi belum tersedia. Daftar antrean di samping diurutkan berdasarkan usia laporan, bukan hasil AI.</p></div>
            </div>
        </section>
    </div>

    <section class="dashboard-card dashboard-full">
        <div class="dashboard-card-heading"><div><span class="eyebrow">KINERJA BERDASARKAN DATA</span><h2>Ringkasan instansi</h2></div></div>
        @if ($performance->isNotEmpty())
            <div class="table-wrap"><table class="data-table"><thead><tr><th>Instansi</th><th>Total laporan</th><th>Dalam proses</th><th>Selesai</th><th>Rata-rata penyelesaian</th><th>Tingkat selesai</th></tr></thead><tbody>
                @foreach ($performance as $row)
                    @php($averageHours = $averageCompletionHours[$row->assigned_agency] ?? null)
                    <tr><td><strong>{{ $row->assigned_agency }}</strong></td><td>{{ $row->total }}</td><td>{{ $row->active_count }}</td><td>{{ $row->completed_count }}</td><td>{{ $averageHours !== null ? $averageHours.' jam' : 'Belum ada data' }}</td><td>{{ $row->total > 0 ? round(($row->completed_count / $row->total) * 100) : 0 }}%</td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <p class="empty-inline">Belum ada penugasan instansi untuk dihitung.</p>
        @endif
    </section>

    <div class="dashboard-grid">
        <section class="dashboard-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">PERLU VERIFIKASI</span><h2>Laporan masuk</h2></div></div>
            @forelse ($recentReports as $report)
                <a class="queue-row" href="{{ route('admin.reports.show', $report) }}">
                    <span class="queue-age">{{ $report->created_at->diffForHumans(null, true) }}</span>
                    <span class="queue-copy">
                        <strong>{{ $report->title }}</strong>
                        <small>{{ $report->user->name }} · {{ $report->report_number }}</small>
                    </span>
                    {{-- DITAMBAH: tampilkan badge status laporan langsung di daftar --}}
                    <span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] }}</span>
                </a>
            @empty
                <p class="empty-inline">Tidak ada laporan yang menunggu verifikasi.</p>
            @endforelse
        </section>
        <section class="dashboard-card">
            <div class="dashboard-card-heading"><div><span class="eyebrow">AKUNTABILITAS</span><h2>Aktivitas admin terbaru</h2></div></div>
            @forelse ($recentAudits as $audit)
                <div class="audit-row"><span class="audit-dot"></span><div><strong>{{ $audit->user->name }}</strong><p>{{ $audit->report ? 'Memperbarui '.$audit->report->report_number : $audit->action }}</p><time>{{ $audit->created_at->translatedFormat('d M Y · H:i') }}</time></div></div>
            @empty
                <p class="empty-inline">Belum ada aktivitas admin tercatat.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
