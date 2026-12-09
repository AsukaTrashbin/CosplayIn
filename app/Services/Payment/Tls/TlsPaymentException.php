<?php

namespace App\Services\Payment\Tls;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * Exception khusus payment gateway TLS.
 * Pesan yang dilempar sudah ramah pengguna sehingga bisa langsung
 * ditampilkan di halaman pembayaran.
 */
class TlsPaymentException extends RuntimeException
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly array $errors = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromResponse(Response $response): self
    {
        $json = $response->json();
        $apiMessage = is_array($json) ? ($json['message'] ?? null) : null;

        $message = match ($response->status()) {
            401 => 'Sesi payment gateway tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            403 => 'Simulasi pembayaran dinonaktifkan oleh payment gateway.',
            404 => 'Tagihan tidak ditemukan di payment gateway.',
            409 => 'Order ID sudah dipakai atau status tagihan sudah final.',
            422 => 'Data ditolak oleh payment gateway.',
            429 => 'Terlalu banyak permintaan ke payment gateway. Coba lagi beberapa saat.',
            default => 'Payment gateway bermasalah (HTTP '.$response->status().').',
        };

        if ($apiMessage && in_array($response->status(), [400, 422, 429], true)) {
            $message .= ' '.$apiMessage;
        }

        $errors = [];
        if (is_array($json) && is_array($json['errors'] ?? null)) {
            foreach ($json['errors'] as $field => $value) {
                $text = is_array($value) ? implode(' ', $value) : (string) $value;
                $errors[] = is_string($field) ? $field.': '.$text : $text;
            }
        }

        return new self($message, $response->status(), array_slice($errors, 0, 3));
    }
}
