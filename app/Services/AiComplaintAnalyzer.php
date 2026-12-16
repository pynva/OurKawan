<?php

namespace App\Services;

class AiComplaintAnalyzer
{
    /**
     * @return array{status: string, message: string}
     */
    public function unavailableResult(): array
    {
        return [
            'status' => 'not_configured',
            'message' => 'Analisis AI belum terhubung. Klasifikasi, urgensi, duplikasi, dan prioritas belum dinilai oleh AI.',
        ];
    }
}
