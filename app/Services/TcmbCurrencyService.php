<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TcmbCurrencyService
{
    /**
     * TCMB günlük XML servisinden EUR satış kurunu getirir (1 saat önbellekli).
     */
    public function getEuroRate(): array
    {
        return Cache::remember('tcmb_eur_rate', 3600, function () {
            try {
                $response = Http::timeout(5)->get('https://www.tcmb.gov.tr/kurlar/today.xml');

                if ($response->successful()) {
                    $xml = simplexml_load_string($response->body());
                    $date = (string) ($xml['Tarih'] ?? now()->format('d.m.Y'));

                    foreach ($xml->Currency as $currency) {
                        if ((string) $currency['Kod'] === 'EUR') {
                            $forexSelling = (float) $currency->ForexSelling;
                            return [
                                'rate' => $forexSelling,
                                'date' => $date,
                                'source' => 'TCMB Resmi Servis',
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Bağlantı hatasında sistem kilitlenmesin, yedek kura düşsün
            }

            return [
                'rate' => 38.5000,
                'date' => now()->format('d.m.Y'),
                'source' => 'Yedek Kur (TCMB Erişilemedi)',
            ];
        });
    }
}
