@extends('layouts.app')

@section('title', 'Laporan warga')

@section('content')
<div class="feed-layout">
    <aside class="feed-sidebar">
        <div class="welcome-card">
            <span class="eyebrow">KOTA KITA, SUARA KITA</span>
            <h1>Perubahan dimulai dari <span class="text-accent">satu laporan.</span></h1>
            <p>Temukan masalah di sekitar, sampaikan dengan mudah, dan pantau tindak lanjutnya secara terbuka.</p>
            @auth
                <a class="button button-primary button-wide" href="{{ route('reports.create') }}">Laporkan masalah <span aria-hidden="true">↗</span></a>
            @else
                <a class="button button-primary button-wide" href="{{ route('register') }}">Mulai melapor <span aria-hidden="true">↗</span></a>
            @endauth
        </div>
        <div class="side-card">
            <span class="eyebrow">KOTA DALAM ANGKA</span>
            <div class="mini-stat"><span>Total laporan</span><strong>{{ number_format($stats['total']) }}</strong></div>
            <div class="mini-stat"><span>Sedang ditangani</span><strong>{{ number_format($stats['inProgress']) }}</strong></div>
            <div class="mini-stat"><span>Tuntas</span><strong>{{ number_format($stats['completed']) }}</strong></div>
            <p class="side-caption">Statistik diperbarui langsung dari laporan warga.</p>
        </div>
        <div class="privacy-note"><span class="privacy-icon">◈</span><span><strong>Privasi warga terjaga</strong><br>Nama pelapor tidak ditampilkan di ruang publik.</span></div>
    </aside>

    <section class="feed-main">
        <div class="section-heading">
            <div><span class="eyebrow">RUANG PUBLIK</span><h2>Suara warga</h2></div>
            <span class="live-label"><span></span> Laporan terbaru</span>
        </div>
        <form class="filter-panel" method="GET" action="{{ route('reports.index') }}">
            <label class="search-field">
                <span class="sr-only">Cari laporan</span>
                <span class="search-icon" aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari laporan, lokasi, atau nomor...">
            </label>
            <label class="sr-only" for="filter-category">Kategori</label>
            <select id="filter-category" name="category">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="filter-status">Status</label>
            <select id="filter-status" name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\Report::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="button button-dark button-small" type="submit">Filter</button>
        </form>

        @forelse ($reports as $report)
            <article class="report-card">
                <div class="report-card-top">
                    <div class="report-author"><span class="avatar avatar-soft">W</span><div><strong>Warga kota</strong><span>Anonim · {{ $report->created_at->translatedFormat('d M Y, H:i') }}</span></div></div>
                    <span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] ?? $report->status }}</span>
                </div>
                @if ($report->photo_path)
                    <a class="report-image-link" href="{{ route('reports.show', ['report' => $report->report_number]) }}">
                        <img class="report-image" src="{{ route('media.show', ['path' => $report->photo_path]) }}" alt="Dokumentasi laporan {{ $report->title }}" loading="lazy">
                    </a>
                @endif
                <div class="report-copy">
                    <div class="report-meta"><span class="category-tag">{{ $report->category->name }}</span><span class="report-number">{{ $report->report_number }}</span></div>
                    <h3><a href="{{ route('reports.show', ['report' => $report->report_number]) }}">{{ $report->title }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($report->description, 250) }}</p>
                    <div class="report-location"><span aria-hidden="true">⌖</span> {{ $report->address }}</div>
                </div>
                <div class="report-card-footer">
                    <a class="text-link" href="{{ route('reports.show', ['report' => $report->report_number]) }}">Lihat perkembangan <span aria-hidden="true">→</span></a>
                    <span class="ai-muted">◌ Analisis AI belum tersedia</span>
                </div>
            </article>
        @empty
            <div class="empty-state">
                <div class="empty-icon">⌕</div>
                <h3>Belum ada laporan yang cocok</h3>
                <p>Coba ubah kata pencarian atau filter, atau jadilah yang pertama melaporkan masalah.</p>
                @auth<a class="button button-primary" href="{{ route('reports.create') }}">Buat laporan</a>@endauth
            </div>
        @endforelse
        <div class="pagination-wrap">{{ $reports->links() }}</div>
    </section>

    <aside class="feed-right">
        <div class="side-card category-card">
            <div class="side-card-title"><span class="eyebrow">RUANG LINGKUP</span><span class="muted">Kategori</span></div>
            @foreach ($categories as $category)
                <a class="category-row" href="{{ route('reports.index', ['category' => $category->id]) }}">
                    <span>{{ $category->name }}</span><span class="category-arrow">↗</span>
                </a>
            @endforeach
        </div>
        <div class="ai-explainer">
            <span class="ai-spark">✳</span><div><strong>AI sebagai pendukung</strong><p>Analisis AI belum diaktifkan. Tidak ada hasil klasifikasi atau prioritas yang dibuat-buat.</p></div>
        </div>
    </aside>
</div>
@endsection
