<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\TenantProfileRequest;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $tenant = $request->user()->tenant;

        $averageRating = Review::query()
            ->where('target', Review::TARGET_TENANT)
            ->whereHas('booking', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->avg('rating');

        return view('tenant.profil', [
            'tenant' => $tenant,
            'averageRating' => $averageRating ? round((float) $averageRating, 1) : 0,
            'totalCostumes' => $tenant->costumes()->count(),
            'completedOrders' => $tenant->bookings()->where('status', Booking::STATUS_COMPLETED)->count(),
        ]);
    }

    public function update(TenantProfileRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $data = $request->validated();

        // Nomor identitas legal dikunci setelah tenant terverifikasi.
        if ($tenant->isActive()) {
            $data['legal_id_number'] = $tenant->legal_id_number;
        }

        $tenant->update($data);

        return redirect()->route('tenant.profile.edit')->with('success', 'Profil toko berhasil diperbarui.');
    }
}
