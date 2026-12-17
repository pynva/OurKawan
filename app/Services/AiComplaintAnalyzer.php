<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Report;
use Illuminate\Support\Str;

class AiComplaintAnalyzer
{
    /**
     * Menganalisis laporan masuk untuk klasifikasi, urgensi, duplikasi, prioritas, dan instansi.
     *
     * @param  array{title: string, description: string, address: string, category_id: int}  $data
     * @return array<string, mixed>
     */
    
    public function analyze(array $data, ?Category $category = null): array
    {
        $text = Str::lower(trim(($data['title'] ?? '').' '.($data['description'] ?? '').' '.($data['address'] ?? '')));

        $score = 35;
        $urgency = 'medium';
        $reasons = [];

        $criticalKeywords = [
            'kebakaran', 'api besar', 'ledakan', 'banjir bandang', 'tanggul jebol',
            'kabel putus', 'kesetrum', 'longsor', 'kecelakaan', 'ambruk', 'runtuh', 'darurat',
        ];
        $highKeywords = [
            'banjir', 'genangan', 'lampu mati', 'gelap total', 'jalan berlubang', 'rusak parah',
            'sampah menumpuk', 'bau menyengat', 'air mati', 'macet parah', 'pohon tumbang', 'fasilitas rusak',
        ];

        foreach ($criticalKeywords as $keyword) {
            if (str_contains($text, $keyword)) {
                $score += 35;
                $urgency = 'critical';
                $reasons[] = "Terdeteksi kata kunci darurat/risiko tinggi: \"{$keyword}\"";
                break;
            }
        }

        if ($urgency !== 'critical') {
            foreach ($highKeywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    $score += 20;
                    $urgency = 'high';
                    $reasons[] = "Terdeteksi dampak layanan/keselamatan: \"{$keyword}\"";
                    break;
                }
            }
        }

        if (empty($reasons)) {
            $reasons[] = 'Laporan rutin layanan publik dengan dampak awal menengah';
        }

        $duplicateReport = $this->findPotentialDuplicate($data['title'] ?? '', $data['description'] ?? '');
        if ($duplicateReport) {
            $score = max(10, $score - 10);
            $reasons[] = "Mirip dengan laporan {$duplicateReport->report_number}";
        }

        $score = min(100, max(10, $score));
        if ($score >= 80) {
            $urgency = 'critical';
        } elseif ($score >= 60 && $urgency === 'medium') {
            $urgency = 'high';
        } elseif ($score < 40) {
            $urgency = 'low';
        }

        $categoryName = $category?->name ?? 'Layanan Umum';
        $agency = $this->recommendAgency($text, $categoryName);
        $classification = "{$categoryName} · Urgensi ".(Report::URGENCIES[$urgency] ?? ucfirst($urgency));

        return [
            'ai_analysis_status' => 'completed',
            'ai_analysis_message' => 'Analisis otomatis selesai dijalankan untuk membantu triase dan prioritas tindak lanjut.',
            'ai_classification' => $classification,
            'ai_duplicate_report_id' => $duplicateReport?->id,
            'ai_agency_recommendation' => $agency,
            'ai_priority_score' => $score,
            'ai_priority_reason' => implode('; ', $reasons).'.',
            'suggested_urgency' => $urgency,
        ];
    }

    private function findPotentialDuplicate(string $title, string $description): ?Report
    {
        $words = collect(preg_split('/\s+/', Str::lower($title)))
            ->filter(fn (string $word): bool => mb_strlen($word) >= 4)
            ->reject(fn (string $word): bool => in_array($word, ['jalan', 'di', 'dan', 'yang', 'ada', 'karena', 'dengan'], true))
            ->take(3)
            ->values();

        if ($words->isEmpty()) {
            return null;
        }

        return Report::query()
            ->where(function ($query) use ($words): void {
                foreach ($words as $word) {
                    $query->orWhere('title', 'like', '%'.$word.'%');
                }
            })
            ->latest()
            ->first();
    }

    private function recommendAgency(string $text, string $categoryName): string
    {
        $lowerCategory = Str::lower($categoryName);

        if (str_contains($text, 'lampu') || str_contains($text, 'pju') || str_contains($text, 'listrik') || str_contains($lowerCategory, 'lampu')) {
            return 'Dinas Perhubungan & Bidang Penerangan';
        }
        if (str_contains($text, 'jalan') || str_contains($text, 'drainase') || str_contains($text, 'banjir') || str_contains($text, 'jembatan') || str_contains($lowerCategory, 'jalan')) {
            return 'Dinas Pekerjaan Umum dan Penataan Ruang';
        }
        if (str_contains($text, 'sampah') || str_contains($text, 'limbah') || str_contains($lowerCategory, 'lingkungan') || str_contains($lowerCategory, 'sampah')) {
            return 'Dinas Lingkungan Hidup';
        }
        if (str_contains($text, 'ambulans') || str_contains($text, 'puskesmas') || str_contains($text, 'wabah') || str_contains($lowerCategory, 'kesehatan')) {
            return 'Dinas Kesehatan';
        }

        return 'Unit Layanan Terpadu Pemerintah Daerah';
    }
}