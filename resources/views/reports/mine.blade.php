@extends('layouts.app')

@section('title', 'Laporan saya')

@section('content')
<div class="my-reports-page">
    <div class="section-heading page-heading"><div><span class="eyebrow">RUANG PRIBADI</span><h1>Laporan saya</h1><p>Pantau setiap langkah tindak lanjut dari laporan yang Anda kirim.</p></div><a class="button button-primary" href="{{ route('reports.create') }}">+ Buat laporan</a></div>
    @forelse ($reports as $report)
        <a class="my-report-row" href="{{ route('reports.show', ['report' => $report->report_number]) }}">
            <span class="my-report-icon">↗</span>
            <span class="my-report-copy"><strong>{{ $report->title }}</strong><span>{{ $report->report_number }} · {{ $report->category->name }} · {{ $report->created_at->translatedFormat('d M Y') }}</span></span>
            <span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] ?? $report->status }}</span>
            <span class="row-arrow">→</span>
        </a>
    @empty
        <div class="empty-state"><div class="empty-icon">⌖</div><h3>Belum ada laporan</h3><p>Laporan yang Anda buat akan muncul di sini dan dapat dipantau perkembangannya.</p><a class="button button-primary" href="{{ route('reports.create') }}">Buat laporan pertama</a></div>
    @endforelse
    <div class="pagination-wrap">{{ $reports->links() }}</div>
</div>
@endsection
