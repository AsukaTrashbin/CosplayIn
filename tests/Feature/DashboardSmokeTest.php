<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Costume;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesCosplayData;
use Tests\TestCase;

class DashboardSmokeTest extends TestCase
{
    use CreatesCosplayData, RefreshDatabase;

    public function test_customer_dashboard_pages_render(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);

        $booking = $this->createBooking($customer, $tenant, $costume, [
            'status' => Booking::STATUS_WAITING_PAYMENT,
        ]);

        Payment::query()->create([
            'booking_id' => $booking->id,
            'method' => 'transfer',
            'external_id' => 'MOCK-SMOKE',
            'amount' => $booking->total,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($customer)->get(route('dashboard'))->assertOk();
        $this->actingAs($customer)->get(route('orders.show', $booking))->assertOk();
        $this->actingAs($customer)->get(route('payment.show', $booking))->assertOk();
        $this->actingAs($customer)->get(route('notifications.index'))->assertOk();
    }

    public function test_home_shows_tenant_costumes_from_the_database(): void
    {
        [, $tenant] = $this->createTenantUser();
        $costume = $this->createCostume($tenant, [
            'character_name' => 'Database Costume',
            'film_name' => 'Naruto Shippuden',
            'is_popular' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Database Costume')
            ->assertSee(route('catalog.show', $costume), false);
    }

    public function test_tenant_dashboard_pages_render(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);
        $booking = $this->createBooking($customer, $tenant, $costume);

        $this->actingAs($tenantUser)->get(route('tenant.dashboard'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.costumes.index'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.costumes.create'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.costumes.edit', $costume))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.categories.index'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.categories.create'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.bookings.index'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.orders.index'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.orders.show', $booking))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.payments.index'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.reports'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.profile.edit'))->assertOk();
        $this->actingAs($tenantUser)->get(route('tenant.profile.edit', ['edit' => 1]))->assertOk();
    }

    public function test_tenant_dashboard_chart_tracks_successful_monthly_payments(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);
        $paidBooking = $this->createBooking($customer, $tenant, $costume);
        $pendingBooking = $this->createBooking($customer, $tenant, $costume);

        Payment::factory()->for($paidBooking)->success()->create([
            'amount' => 123456,
            'external_id' => 'DASHBOARD-CHART-SUCCESS',
        ]);
        Payment::factory()->for($pendingBooking)->create([
            'amount' => 900000,
            'external_id' => 'DASHBOARD-CHART-PENDING',
        ]);

        $response = $this->actingAs($tenantUser)->get(route('tenant.dashboard'));

        $response->assertOk()->assertSee('tenant-sales-chart', false);
        $this->assertMatchesRegularExpression(
            '/class="tenant-sales-bar is-current"[^>]+title="[^"]*Rp123\.456"/',
            $response->getContent()
        );
        $this->assertStringNotContainsString('Rp1.023.456', $response->getContent());
        $this->assertStringNotContainsString('Laporan', $response->getContent());
    }

    public function test_tenant_order_details_appear_only_after_selecting_a_row(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);
        $pendingBooking = $this->createBooking($customer, $tenant, $costume, [
            'status' => Booking::STATUS_WAITING_CONFIRMATION,
        ]);
        $paidBooking = $this->createBooking($customer, $tenant, $costume, [
            'status' => Booking::STATUS_WAITING_PAYMENT,
        ]);

        $this->actingAs($tenantUser)
            ->get(route('tenant.orders.index'))
            ->assertOk()
            ->assertSee('ID pesanan')
            ->assertSee('Penyewa / Kostum')
            ->assertSee('Tanggal sewa')
            ->assertDontSee('Detail pengajuan');

        $this->actingAs($tenantUser)
            ->get(route('tenant.orders.index', ['selected' => $pendingBooking->id]))
            ->assertOk()
            ->assertSee('Detail pengajuan')
            ->assertSee('Pengembalian')
            ->assertSee('Setujui')
            ->assertSee('Tolak / penuh');

        $this->actingAs($tenantUser)
            ->get(route('tenant.orders.index', ['selected' => $paidBooking->id]))
            ->assertOk()
            ->assertSee('Pengajuan sudah ditanggapi.')
            ->assertDontSee('Setujui')
            ->assertDontSee('Tolak / penuh');
    }

    public function test_tenant_cannot_select_another_tenants_booking_on_order_list(): void
    {
        [$tenantUser] = $this->createTenantUser();
        [, $otherTenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($otherTenant);
        $booking = $this->createBooking($customer, $otherTenant, $costume, [
            'status' => Booking::STATUS_WAITING_CONFIRMATION,
        ]);

        $this->actingAs($tenantUser)
            ->get(route('tenant.orders.index', ['selected' => $booking->id]))
            ->assertOk()
            ->assertDontSee('Detail pengajuan')
            ->assertDontSee($booking->booking_code);
    }

    public function test_selected_return_order_shows_manual_fields_and_daily_fee_preview(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);
        $booking = $this->createBooking($customer, $tenant, $costume, [
            'status' => Booking::STATUS_RENTED,
            'rental_date' => now()->subDays(5)->toDateString(),
            'return_date' => now()->subDays(2)->toDateString(),
        ]);

        $this->actingAs($tenantUser)
            ->get(route('tenant.orders.index', ['selected' => $booking->id]))
            ->assertOk()
            ->assertSee('Tanggal pengembalian')
            ->assertSee('Kondisi kostum')
            ->assertSee('Denda keterlambatan (otomatis)')
            ->assertSee('data-fee-per-day="50000"', false)
            ->assertDontSee('name="klaim_kerusakan"', false);
    }

    public function test_admin_dashboard_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        [$tenantUser, $tenant] = $this->createTenantUser();
        $customer = $this->createCustomer();
        $costume = $this->createCostume($tenant);
        $booking = $this->createBooking($customer, $tenant, $costume);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.tenants.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transactions.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.transactions.show', $booking))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk();
    }

    public function test_tenant_can_create_and_update_costume(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();

        $payload = [
            'film_name' => 'Naruto Shippuden',
            'character_name' => 'Kostum Baru',
            'description' => 'Deskripsi lengkap.',
            'accessories' => 'Wig.',
            'gender' => 'unisex',
            'city' => 'Bandung',
            'price_per_day' => 150000,
            'deposit' => 100000,
            'is_active' => '1',
            'stock_s' => 1,
            'stock_m' => 2,
            'stock_l' => 1,
            'stock_xl' => 0,
        ];

        $this->actingAs($tenantUser)
            ->post(route('tenant.costumes.store'), $payload)
            ->assertRedirect(route('tenant.costumes.index'));

        $costume = Costume::query()->where('character_name', 'Kostum Baru')->firstOrFail();

        $this->assertSame($tenant->id, $costume->tenant_id);
        $this->assertSame('Naruto Shippuden', $costume->film_name);
        $this->assertDatabaseHas('costume_sizes', [
            'costume_id' => $costume->id,
            'size' => 'M',
            'stock' => 2,
        ]);

        $this->actingAs($tenantUser)
            ->put(route('tenant.costumes.update', $costume), array_merge($payload, [
                'character_name' => 'Kostum Update',
                'stock_m' => 5,
            ]))
            ->assertRedirect(route('tenant.costumes.index'));

        $this->assertSame('Kostum Update', $costume->fresh()->character_name);
        $this->assertDatabaseHas('costume_sizes', [
            'costume_id' => $costume->id,
            'size' => 'M',
            'stock' => 5,
        ]);
    }

    public function test_tenant_upload_replaces_the_seeded_costume_placeholder(): void
    {
        Storage::fake('public');
        [$tenantUser, $tenant] = $this->createTenantUser();
        Storage::disk('public')->put('profile_photos/old-photo.jpg', 'old photo');
        $tenant->update(['profile_photo' => 'old-photo.jpg']);
        $costume = $this->createCostume($tenant);
        $placeholder = $costume->images()->create(['path' => 'images/placeholder.svg']);

        $this->actingAs($tenantUser)
            ->put(route('tenant.costumes.update', $costume), [
                'film_name' => 'Naruto Shippuden',
                'character_name' => 'Naruto Uzumaki',
                'description' => 'Kostum lengkap.',
                'gender' => 'unisex',
                'city' => 'Jakarta',
                'price_per_day' => 150000,
                'deposit' => 0,
                'stock_s' => 0,
                'stock_m' => 1,
                'stock_l' => 0,
                'stock_xl' => 0,
                'is_active' => 1,
                'images' => [UploadedFile::fake()->image('naruto.jpg')],
            ])
            ->assertRedirect(route('tenant.costumes.index'));

        $image = $costume->images()->firstOrFail();
        $this->assertSame($placeholder->id, $image->id);
        $this->assertNotSame('images/placeholder.svg', $image->path);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_tenant_can_update_store_profile_and_contact_details(): void
    {
        Storage::fake('public');
        [$tenantUser, $tenant] = $this->createTenantUser();

        $this->actingAs($tenantUser)
            ->put(route('tenant.profile.update'), [
                'store_name' => 'Cosplay Kingdom Baru',
                'city' => 'Jakarta',
                'address' => 'Jl. Cosplay No. 10',
                'description' => 'Sewa kostum anime.',
                'phone' => '081234567890',
                'email' => 'store@example.test',
                'whatsapp' => '081234567891',
                'instagram' => '@cosplaykingdom',
                'operating_hours' => '09.00 - 21.00',
                'bank_account' => 'BCA ****7890',
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
                'legal_name' => 'Pemilik Test',
                'legal_id_number' => '3171234567890001',
            ])
            ->assertRedirect(route('tenant.profile.edit'));

        $this->assertSame('Cosplay Kingdom Baru', $tenant->fresh()->store_name);
        $this->assertSame('store@example.test', $tenant->fresh()->email);
        $this->assertSame('@cosplaykingdom', $tenant->fresh()->instagram);
        Storage::disk('public')->assertExists('profile_photos/'.$tenant->fresh()->profile_photo);
        Storage::disk('public')->assertMissing('profile_photos/old-photo.jpg');

        $this->actingAs($tenantUser)
            ->get(route('tenant.profile.edit'))
            ->assertOk()
            ->assertSee('ci-success-toast', false)
            ->assertSee('Profil toko berhasil diperbarui.')
            ->assertSee(Storage::disk('public')->url('profile_photos/'.$tenant->fresh()->profile_photo), false);
    }

    public function test_other_tenant_cannot_modify_costume(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        [$otherTenantUser, $otherTenant] = $this->createTenantUser();
        $costume = $this->createCostume($otherTenant);

        $this->actingAs($tenantUser)
            ->get(route('tenant.costumes.edit', $costume))
            ->assertForbidden();

        $this->actingAs($tenantUser)
            ->delete(route('tenant.costumes.destroy', $costume))
            ->assertForbidden();
    }

    public function test_inactive_tenant_is_blocked_from_dashboard(): void
    {
        [$tenantUser, $tenant] = $this->createTenantUser();
        $tenant->update(['status' => 'inactive']);

        $this->actingAs($tenantUser)
            ->get(route('tenant.dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }
}
