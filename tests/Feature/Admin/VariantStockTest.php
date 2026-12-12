<?php

namespace Tests\Feature\Admin;

use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VariantStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh --seed');
    }

    protected function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function actingAsGuest(): void
    {
        $this->app['auth']->forgetGuards();
    }

    protected function makeVariant(array $attributes = []): ProductVariant
    {
        return ProductVariant::factory()->create(array_merge([
            'stock_on_hand' => 10,
            'stock_reserved' => 0,
        ], $attributes));
    }

    /** a. admin dan owner bisa menambah dan mengurangi stok, movement tercatat tepat sekali. */
    public function test_admin_and_owner_can_adjust_stock_with_single_movement(): void
    {
        foreach (['admin', 'owner'] as $role) {
            $user = $this->createUserWithRole($role);
            $variant = $this->makeVariant(['stock_on_hand' => 10]);

            $before = $variant->stockMovements()->count();

            $response = $this->actingAs($user)
                ->post(route('admin.variants.adjustStock', $variant), [
                    'delta' => 5,
                    'reason' => 'Koreksi stok masuk',
                ]);

            $response->assertSessionHas('success');

            $variant->refresh();
            $this->assertEquals(15, $variant->stock_on_hand);
            $this->assertEquals($before + 1, $variant->stockMovements()->count());
            $this->assertEquals(5, $variant->stockMovements()->latest()->first()->quantity_delta);
            $this->assertEquals('adjustment_in', $variant->stockMovements()->latest()->first()->movement_type);
            $this->assertEquals($user->id, $variant->stockMovements()->latest()->first()->actor_user_id);

            // Kurang stok (delta negatif)
            $this->actingAs($user)
                ->post(route('admin.variants.adjustStock', $variant), [
                    'delta' => -4,
                    'reason' => 'Koreksi stok keluar',
                ]);

            $variant->refresh();
            $this->assertEquals(11, $variant->stock_on_hand);
            $this->assertEquals($before + 2, $variant->stockMovements()->count());
            $this->assertEquals(-4, $variant->stockMovements()->latest()->first()->quantity_delta);
            $this->assertEquals('adjustment_out', $variant->stockMovements()->latest()->first()->movement_type);
        }
    }

    /** a. owner juga bisa melalui mode "set jumlah akhir". */
    public function test_owner_can_set_stock_via_target_mode(): void
    {
        $owner = $this->createUserWithRole('owner');
        $variant = $this->makeVariant(['stock_on_hand' => 10]);

        $this->actingAs($owner)
            ->post(route('admin.variants.adjustStock', $variant), [
                'mode' => 'set',
                'target_stock' => 25,
                'reason' => 'Set stok setelah penerimaan gudang',
            ])
            ->assertSessionHas('success');

        $variant->refresh();
        $this->assertEquals(25, $variant->stock_on_hand);
        $this->assertEquals(1, $variant->stockMovements()->where('movement_type', 'adjustment_in')->count());
        $this->assertEquals(15, $variant->stockMovements()->latest()->first()->quantity_delta);
    }

    /** b. edit stok lewat form update tidak menghasilkan stok ganda (10 -> 15 hasilnya 15). */
    public function test_update_form_does_not_double_count_stock(): void
    {
        $admin = $this->createUserWithRole('admin');
        $variant = $this->makeVariant(['stock_on_hand' => 10]);
        $product = $variant->product;

        $this->actingAs($admin)
            ->put(route('admin.variants.update', $variant), array_merge($variant->only(['product_id', 'size_id', 'color_id', 'sku', 'price']), [
                'sku' => $variant->sku.'-UPD',
                'stock_on_hand' => 15,
                'stock_reason' => 'Update stok langsung dari form edit',
                'price' => $variant->price,
            ]))
            ->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success');

        $variant->refresh();
        $this->assertEquals(15, $variant->stock_on_hand, 'Stok harus tepat sesuai input, tidak dijumlahkan ganda');

        $movement = $variant->stockMovements()->latest()->first();
        $this->assertEquals(5, $movement->quantity_delta);
        $this->assertEquals('adjustment_in', $movement->movement_type);
        $this->assertEquals(1, $variant->stockMovements()->count());
    }

    /** c. stok tidak boleh dikurangi di bawah 0. */
    public function test_stock_cannot_be_negative(): void
    {
        $admin = $this->createUserWithRole('admin');
        $variant = $this->makeVariant(['stock_on_hand' => 5]);

        $this->actingAs($admin)
            ->post(route('admin.variants.adjustStock', $variant), [
                'delta' => -9,
                'reason' => 'Terlalu banyak',
            ])
            ->assertSessionHasErrors('stock_on_hand');

        $variant->refresh();
        $this->assertEquals(5, $variant->stock_on_hand);
        $this->assertEquals(0, $variant->stockMovements()->count());
    }

    /** c. stok akhir tidak boleh lebih kecil dari stock_reserved. */
    public function test_stock_cannot_be_below_reserved(): void
    {
        $admin = $this->createUserWithRole('admin');
        $variant = $this->makeVariant(['stock_on_hand' => 10, 'stock_reserved' => 4]);

        // Mengurangi hingga akhir 3 (< reserved 4) harus ditolak.
        $this->actingAs($admin)
            ->post(route('admin.variants.adjustStock', $variant), [
                'delta' => -7,
                'reason' => 'Melebihi batas reservasi',
            ])
            ->assertSessionHasErrors('stock_on_hand');

        $variant->refresh();
        $this->assertEquals(10, $variant->stock_on_hand);
        $this->assertEquals(0, $variant->stockMovements()->count());

        // Mengurangi hingga akhir tepat 4 (sama dengan reserved) harus diperbolehkan.
        $this->actingAs($admin)
            ->post(route('admin.variants.adjustStock', $variant), [
                'delta' => -6,
                'reason' => 'Sampai batas reservasi',
            ])
            ->assertSessionHas('success');

        $variant->refresh();
        $this->assertEquals(4, $variant->stock_on_hand);
        $this->assertEquals(1, $variant->stockMovements()->count());
    }

    /** c. update form juga mencegah stok di bawah reservasi dan nol. */
    public function test_update_form_rejects_below_reserved_and_zero(): void
    {
        $admin = $this->createUserWithRole('admin');
        $variant = $this->makeVariant(['stock_on_hand' => 10, 'stock_reserved' => 4]);
        $product = $variant->product;

        $base = array_merge($variant->only(['product_id', 'size_id', 'color_id', 'sku', 'price']), [
            'sku' => $variant->sku.'-UPD',
            'price' => $variant->price,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.variants.update', $variant), array_merge($base, [
                'stock_on_hand' => 2,
                'stock_reason' => 'Terlalu rendah',
            ]))
            ->assertSessionHasErrors('stock_on_hand');

        $this->actingAs($admin)
            ->put(route('admin.variants.update', $variant), array_merge($base, [
                'stock_on_hand' => -1,
                'stock_reason' => 'Negatif',
            ]))
            ->assertSessionHasErrors('stock_on_hand');

        $variant->refresh();
        $this->assertEquals(10, $variant->stock_on_hand);
        $this->assertEquals(0, $variant->stockMovements()->count());
    }

    /** c. update form wajibkan alasan saat stok berubah. */
    public function test_update_form_requires_reason_when_stock_changes(): void
    {
        $admin = $this->createUserWithRole('admin');
        $variant = $this->makeVariant(['stock_on_hand' => 10]);

        $base = array_merge($variant->only(['product_id', 'size_id', 'color_id', 'sku', 'price']), [
            'sku' => $variant->sku.'-UPD',
            'price' => $variant->price,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.variants.update', $variant), array_merge($base, [
                'stock_on_hand' => 12,
            ]))
            ->assertSessionHasErrors('stock_reason');

        $variant->refresh();
        $this->assertEquals(10, $variant->stock_on_hand);
    }

    /** d. kasir dan customer mendapat 403, tamu diarahkan ke login. */
    public function test_cashier_and_customer_are_forbidden_guest_redirected_to_login(): void
    {
        $cashier = $this->createUserWithRole('cashier');
        $customer = $this->createUserWithRole('customer');
        $variant = $this->makeVariant();

        $this->actingAs($cashier)
            ->post(route('admin.variants.adjustStock', $variant), ['delta' => 5, 'reason' => 'x'])
            ->assertStatus(403);

        $this->actingAs($customer)
            ->post(route('admin.variants.adjustStock', $variant), ['delta' => 5, 'reason' => 'x'])
            ->assertStatus(403);

        $this->actingAsGuest();
        $this->post(route('admin.variants.adjustStock', $variant), ['delta' => 5, 'reason' => 'x'])
            ->assertRedirect(route('login'));

        // Tidak ada perubahan stok pada semua percobaan di atas.
        $variant->refresh();
        $this->assertEquals(10, $variant->stock_on_hand);
        $this->assertEquals(0, $variant->stockMovements()->count());
    }

    /** Otorisasi lewat policy: cashier tidak punya stock.adjust. */
    public function test_stock_adjust_policy_denies_non_admin_owner(): void
    {
        $variant = $this->makeVariant();

        $cashier = $this->createUserWithRole('cashier');
        $this->assertFalse($cashier->can('adjust', $variant));

        $customer = $this->createUserWithRole('customer');
        $this->assertFalse($customer->can('adjust', $variant));

        $admin = $this->createUserWithRole('admin');
        $this->assertTrue($admin->can('adjust', $variant));

        $owner = $this->createUserWithRole('owner');
        $this->assertTrue($owner->can('adjust', $variant));
    }
}
