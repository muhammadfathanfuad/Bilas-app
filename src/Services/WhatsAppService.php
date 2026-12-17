<?php

declare(strict_types=1);

namespace App\Services;

use CURLFile;

final class WhatsAppService
{
    private bool $enabled;
    private string $apiUrl;
    private string $basicAuth;
    private string $appName;
    private string $appUrl;

    public function __construct()
    {
        $enabledRaw = strtolower((string) (getenv('WA_ENABLED') ?: 'false'));
        $this->enabled = in_array($enabledRaw, ['1', 'true', 'yes', 'on'], true);
        $this->apiUrl = rtrim((string) (getenv('WA_API_URL') ?: 'http://whatsapp:3000'), '/');
        $this->basicAuth = (string) (getenv('WA_BASIC_AUTH') ?: '');
        $this->appName = (string) (getenv('APP_NAME') ?: 'Bilas');
        $this->appUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost:8090'), '/');
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Normalisasi nomor HP Indonesia menjadi format JID WhatsApp (628xxx@s.whatsapp.net).
     */
    public function normalizeJid(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }

        return $digits . '@s.whatsapp.net';
    }

    /**
     * Kirim pesan teks ke nomor WhatsApp via go-whatsapp-web-multidevice.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function sendText(string $phone, string $message): array
    {
        if (!$this->enabled) {
            return ['ok' => false, 'error' => 'Notifikasi WhatsApp dinonaktifkan.'];
        }

        $jid = $this->normalizeJid($phone);
        if ($jid === '') {
            return ['ok' => false, 'error' => 'Nomor telepon pelanggan tidak valid.'];
        }

        $payload = json_encode([
            'phone'   => $jid,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);

        return $this->request('/send/message', $payload ?: '{}', [
            'Content-Type: application/json',
        ]);
    }

    /**
     * Kirim gambar beserta caption (mendukung path file lokal maupun URL).
     *
     * @return array{ok: bool, error: ?string}
     */
    public function sendImage(string $phone, string $imagePathOrUrl, string $caption = ''): array
    {
        if (!$this->enabled) {
            return ['ok' => false, 'error' => 'Notifikasi WhatsApp dinonaktifkan.'];
        }

        $jid = $this->normalizeJid($phone);
        if ($jid === '') {
            return ['ok' => false, 'error' => 'Nomor telepon pelanggan tidak valid.'];
        }

        if (is_file($imagePathOrUrl)) {
            $mime = function_exists('mime_content_type')
                ? (mime_content_type($imagePathOrUrl) ?: 'image/png')
                : 'image/png';
            $postFields = [
                'phone'   => $jid,
                'caption' => $caption,
                'image'   => new CURLFile($imagePathOrUrl, $mime, basename($imagePathOrUrl)),
            ];
            return $this->request('/send/image', $postFields, []);
        }

        $payload = json_encode([
            'phone'   => $jid,
            'caption' => $caption,
            'url'     => $imagePathOrUrl,
        ], JSON_UNESCAPED_UNICODE);

        return $this->request('/send/image', $payload ?: '{}', [
            'Content-Type: application/json',
        ]);
    }

    /**
     * Kirim rincian nota pesanan baru beserta gambar QR Code ke WhatsApp pelanggan.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function sendOrderCreatedNotification(array $pesanan, array $opsi = []): array
    {
        $phone = (string) ($pesanan['no_telepon'] ?? '');
        $message = $this->buildOrderMessage($pesanan, $opsi);

        return $this->sendTrackingQrWithCaption($phone, (string) $pesanan['kode_nota'], $message);
    }

    /**
     * Kirim notifikasi WhatsApp beserta gambar QR Code saat pesanan berstatus Siap Diambil.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function sendOrderReadyNotification(array $pesanan, string $keterangan = ''): array
    {
        $phone = (string) ($pesanan['no_telepon'] ?? '');
        $formatRp = static fn(float|int|string $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $statusBayar = ($pesanan['status_bayar'] ?? '') === 'lunas' ? 'Lunas' : 'Belum Lunas';

        $lines = [
            "*{$this->appName} Laundry*",
            "Halo Kak *{$pesanan['pelanggan_nama']}*, cucian Anda sudah selesai dan *Siap Diambil*.",
            '',
            "Kode Nota: *{$pesanan['kode_nota']}*",
            "Layanan: {$pesanan['layanan_nama']}",
            'Total Biaya: ' . $formatRp($pesanan['total_biaya']),
            "Status Bayar: {$statusBayar}",
        ];

        $keterangan = trim($keterangan);
        if ($keterangan !== '') {
            $lines[] = "Keterangan: {$keterangan}";
        }

        $lines[] = '';
        $lines[] = 'Tunjukkan kode nota / QR di atas saat pengambilan. Detail pesanan:';
        $lines[] = "{$this->appUrl}/lacak?kode=" . urlencode((string) $pesanan['kode_nota']);

        return $this->sendTrackingQrWithCaption($phone, (string) $pesanan['kode_nota'], implode("\n", $lines));
    }

    /**
     * Generate QR Code pelacakan dan kirim bersama caption (fallback ke teks jika qrencode tidak tersedia).
     *
     * @return array{ok: bool, error: ?string}
     */
    private function sendTrackingQrWithCaption(string $phone, string $kodeNota, string $caption): array
    {
        $trackingUrl = "{$this->appUrl}/lacak?kode=" . urlencode($kodeNota);
        $qrPath = $this->generateQrPng($trackingUrl, $kodeNota);

        if ($qrPath !== null) {
            try {
                return $this->sendImage($phone, $qrPath, $caption);
            } finally {
                @unlink($qrPath);
            }
        }

        return $this->sendText($phone, $caption);
    }

    private function generateQrPng(string $content, string $kodeNota): ?string
    {
        if (!function_exists('exec')) {
            return null;
        }

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $kodeNota) ?: 'nota';
        $tmpFile = sys_get_temp_dir() . '/bilas_qr_' . $safeCode . '_' . uniqid('', true) . '.png';

        $cmd = sprintf(
            'qrencode -o %s -s 8 -m 2 %s 2>/dev/null',
            escapeshellarg($tmpFile),
            escapeshellarg($content)
        );
        $exitCode = 1;
        $output = [];
        @exec($cmd, $output, $exitCode);

        if ($exitCode === 0 && is_file($tmpFile) && filesize($tmpFile) > 0) {
            return $tmpFile;
        }

        if (is_file($tmpFile)) {
            @unlink($tmpFile);
        }

        return null;
    }

    private function buildOrderMessage(array $pesanan, array $opsi): string
    {
        $formatRp = static fn(float|int|string $n): string => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $qty = rtrim(rtrim(number_format((float) $pesanan['kuantitas'], 2, '.', ''), '0'), '.');
        $statusBayar = ($pesanan['status_bayar'] ?? '') === 'lunas' ? 'Lunas' : 'Belum Lunas';
        $estimasi = !empty($pesanan['estimasi_selesai'])
            ? date('d/m/Y H:i', strtotime((string) $pesanan['estimasi_selesai']))
            : '-';

        $lines = [
            "*{$this->appName} Laundry*",
            "Halo Kak *{$pesanan['pelanggan_nama']}*, pesanan Anda telah kami terima.",
            '',
            "Kode Nota: *{$pesanan['kode_nota']}*",
            "Layanan: {$pesanan['layanan_nama']} ({$qty} {$pesanan['satuan_label']})",
            'Harga Dasar: ' . $formatRp($pesanan['harga_dasar']),
        ];

        if (!empty($opsi)) {
            $opsiTexts = array_map(
                static fn(array $o): string => "{$o['nama']} (" . $formatRp($o['nominal_terhitung']) . ')',
                $opsi
            );
            $lines[] = 'Opsi Tambahan: ' . implode(', ', $opsiTexts);
        }

        $lines[] = '*Total Biaya: ' . $formatRp($pesanan['total_biaya']) . '*';
        $lines[] = "Status Bayar: {$statusBayar}";
        $lines[] = "Estimasi Selesai: {$estimasi}";

        if (!empty($pesanan['catatan'])) {
            $lines[] = "Catatan: {$pesanan['catatan']}";
        }

        $lines[] = '';
        $lines[] = 'Lacak status cucian Anda di:';
        $lines[] = "{$this->appUrl}/lacak?kode=" . urlencode((string) $pesanan['kode_nota']);

        return implode("\n", $lines);
    }

    /**
     * Eksekusi HTTP POST ke gateway GOWA dengan timeout singkat.
     *
     * @param string|array<string, mixed> $body
     * @param list<string> $headers
     * @return array{ok: bool, error: ?string}
     */
    private function request(string $endpoint, string|array $body, array $headers): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        if ($this->basicAuth !== '') {
            $headers[] = 'Authorization: Basic ' . base64_encode($this->basicAuth);
        }

        $ch = curl_init($this->apiUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return ['ok' => false, 'error' => 'Koneksi ke gateway WA gagal: ' . $curlError];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $decoded = json_decode((string) $response, true);
            $msg = is_array($decoded) && !empty($decoded['message'])
                ? (string) $decoded['message']
                : "HTTP {$httpCode}";
            return ['ok' => false, 'error' => "Gateway WA menolak request ({$msg})."];
        }

        return ['ok' => true, 'error' => null];
    }
}
