<?php

namespace App\Services\Payment;

use App\Models\Booking;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Daftar metode pembayaran yang bisa dipilih customer.
     *
     * @return array<string, array{label:string, fee:int|float, fee_type:string, expires_minutes:int|null}>
     */
    public function availableMethods(): array;

    /**
     * @return array{external_id:string, status:string, instructions:array<string, mixed>}
     */
    public function createTransaction(Booking $booking, string $method): array;

    /**
     * Ambil detail/status tagihan terbaru dari gateway.
     *
     * @return array<string, mixed>
     */
    public function getTransaction(string $reference): array;

    /**
     * Simulasi perubahan status (khusus gateway yang mendukung).
     *
     * @return array<string, mixed>
     */
    public function simulate(string $reference, string $status, ?string $reason = null): array;

    /**
     * Batalkan tagihan yang masih pending.
     *
     * @return array<string, mixed>
     */
    public function cancel(string $reference): array;

    public function supportsSimulation(): bool;

    /**
     * Verifikasi signature webhook. Dipisahkan agar mudah diganti
     * dengan implementasi gateway lain.
     */
    public function verifySignature(Request $request): bool;

    /**
     * @return array{external_id:string, status:string, amount:?int, raw:array<string, mixed>}
     */
    public function parseNotification(Request $request): array;
}
