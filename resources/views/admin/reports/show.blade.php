@extends('layouts.app')

@section('title', $report->title)

@section('content')
<div class="detail-layout">
    <section class="detail-main">
        <a class="back-link" href="{{ route('reports.index') }}">← Kembali ke ruang publik</a>
        <article class="report-card detail-card">
            <div class="report-card-top">
                <div class="report-author"><span class="avatar avatar-soft">W</span><div><strong>Warga kota</strong><span>Anonim · {{ $report->created_at->translatedFormat('d M Y, H:i') }}</span></div></div>
                <span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] ?? $report->status }}</span>
            </div>
            @if ($report->photo_path)
                <img class="detail-image" src="{{ route('media.show', ['path' => $report->photo_path]) }}" alt="Dokumentasi laporan {{ $report->title }}">
            @endif
            <div class="report-copy detail-copy">
                <div class="report-meta"><span class="category-tag">{{ $report->category->name }}</span><span class="report-number">{{ $report->report_number }}</span></div>
                <h1>{{ $report->title }}</h1>
                <p class="detail-description">{{ $report->description }}</p>
                <div class="report-location"><span aria-hidden="true">⌖</span> {{ $report->address }}</div>
                @if ($report->latitude && $report->longitude)
                    <a class="map-link" href="https://www.google.com/maps?q={{ $report->latitude }},{{ $report->longitude }}" target="_blank" rel="noopener noreferrer">Lihat titik koordinat di peta ↗</a>
                @endif
            </div>
            {{-- DIUBAH (di baris 22-25): tampilkan hasil analisis AI --}}
            <div class="ai-status-panel">
                <span class="ai-spark">✳</span>
                <div>
                    <strong>{{ $report->ai_classification ?? 'Analisis Prioritas AI' }}</strong>
                    <p>{{ $report->ai_analysis_message ?? 'Hasil evaluasi prioritas dan rekomendasi instansi.' }}</p>
                    @if ($report->ai_priority_score !== null)
                        <p><strong>Skor Prioritas:</strong> {{ $report->ai_priority_score }}/100 · <strong>Rekomendasi:</strong> {{ $report->ai_agency_recommendation ?? '-' }}</p>
                    @endif
                    @if ($report->ai_priority_reason)
                        <p>{{ $report->ai_priority_reason }}</p>
                    @endif
                </div>
            </div>
        </article>
        <section class="timeline-card">
            <div class="section-heading"><div><span class="eyebrow">TRANSPARANSI PUBLIK</span><h2>Perkembangan laporan</h2></div></div>
            @if ($report->statusHistory->isNotEmpty())
                <ol class="timeline">
                    @foreach ($report->statusHistory as $history)
                        <li class="timeline-item">
                            <span class="timeline-dot {{ $loop->first ? 'timeline-dot-current' : '' }}"></span>
                            <div class="timeline-content">
                                <div class="timeline-title"><strong>{{ \App\Models\Report::STATUSES[$history->to_status] ?? $history->to_status }}</strong><time>{{ $history->created_at->translatedFormat('d M Y · H:i') }}</time></div>
                                @if ($history->notes)<p>{{ $history->notes }}</p>@endif
                                @if ($history->agency)<span class="agency-label">Ditangani: {{ $history->agency }}</span>@endif
                                @if ($history->evidence_path)<img class="timeline-evidence" src="{{ route('media.show', ['path' => $history->evidence_path]) }}" alt="Dokumentasi tindak lanjut">@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="muted">Belum ada pembaruan status.</p>
            @endif
        </section>

        {{-- DITAMBAH (di antara baris 43 dan 44): ruang diskusi / jawaban publik ala Quora --}}
        <section class="timeline-card" style="margin-top: 16px;">
            <div class="section-heading">
                <div><span class="eyebrow">DISKUSI WARGA</span><h2>Jawaban & tanggapan publik</h2></div>
            </div>

            @auth
                <form method="POST" action="{{ route('reports.discussions.store', $report) }}" style="margin-bottom: 18px;">
                    @csrf
                    <div class="form-field">
                        <label for="discussion_body">Tulis tanggapan atau informasi tambahan</label>
                        <textarea id="discussion_body" name="body" rows="3" minlength="3" maxlength="2000" placeholder="Bagikan konteks lokasi, kondisi terkini, atau saran penanganan..." required>{{ old('body') }}</textarea>
                        @error('body')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <button class="button button-primary button-small" type="submit">Kirim tanggapan</button>
                </form>
            @else
                <p class="muted" style="margin-bottom: 14px;"><a class="text-link" href="{{ route('login') }}">Masuk</a> untuk ikut memberikan tanggapan pada diskusi laporan ini.</p>
            @endauth

            @forelse ($report->discussions as $discussion)
                <div class="audit-row">
                    <span class="audit-dot"></span>
                    <div>
                        <strong>{{ $discussion->user?->name ?? 'Warga' }}</strong>
                        <p>{{ $discussion->body }}</p>
                        <time>{{ $discussion->created_at->translatedFormat('d M Y · H:i') }}</time>
                    </div>
                </div>
            @empty
                <p class="empty-inline">Belum ada tanggapan diskusi untuk laporan ini.</p>
            @endforelse
        </section>
    </section>
    <aside class="detail-aside">
        <div class="side-card tracking-card">
            <span class="eyebrow">RINGKASAN</span>
            <div class="tracking-status"><span class="status-badge status-{{ $report->status }}">{{ \App\Models\Report::STATUSES[$report->status] ?? $report->status }}</span></div>
            <div class="tracking-row"><span>Nomor laporan</span><strong>{{ $report->report_number }}</strong></div>
            <div class="tracking-row"><span>Kategori</span><strong>{{ $report->category->name }}</strong></div>
            <div class="tracking-row"><span>Dikirim</span><strong>{{ $report->created_at->translatedFormat('d M Y') }}</strong></div>
            <div class="tracking-row"><span>Urgensi</span><strong>{{ $report->urgency ? (\App\Models\Report::URGENCIES[$report->urgency] ?? $report->urgency) : 'Belum diverifikasi' }}</strong></div>
            @if ($report->assigned_agency)<div class="tracking-row"><span>Instansi</span><strong>{{ $report->assigned_agency }}</strong></div>@endif
            @if ($report->urgency_reason)<div class="reason-box"><span class="eyebrow">KETERANGAN URGENSI</span><p>{{ $report->urgency_reason }}</p></div>@endif
        </div>
        @auth
            @if (auth()->id() === $report->user_id)
                <div class="privacy-note"><span class="privacy-icon">◈</span><span>Laporan ini terhubung dengan akun Anda. Daftar laporan pribadi Anda hanya dapat dibuka setelah masuk ke akun.</span></div>
            @endif
        @endauth
    </aside>
</div>
@endsection