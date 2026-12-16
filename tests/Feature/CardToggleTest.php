<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CardToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_toggle_counts_only_eligible_cards(): void
    {
        $admin = User::factory()->create();
        Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');
        $this->withToken($admin->createToken('test')->plainTextToken);
        $merchant = Merchant::create(['user_id' => $admin->id, 'name' => '测试', 'slug' => 'test', 'status' => 1]);
        $product = Product::create(['merchant_id' => $merchant->id, 'name' => '测试商品', 'slug' => 'test', 'price' => 100]);
        $ids = [];
        foreach (['unused', 'unused', 'locked', 'used', 'unused'] as $index => $status) {
            $ids[] = Card::create([
                'product_id' => $product->id,
                'content' => 'fixture'.$index,
                'content_hash' => hash('sha256', 'fixture'.$index),
                'status' => $status,
                'order_id' => $index === 4 ? 42 : null,
            ])->id;
        }

        $this->postJson('/api/admin/cards/disable', ['ids' => $ids])->assertOk()->assertJsonPath('disabled', 2);
        $this->postJson('/api/admin/cards/disable', ['ids' => [$ids[2]]])->assertOk()->assertJsonPath('disabled', 0);
        $this->assertSame(['disabled', 'disabled', 'locked', 'used', 'unused'], Card::orderBy('id')->pluck('status')->all());
        $this->postJson('/api/admin/cards/enable', ['ids' => $ids])->assertOk()->assertJsonPath('enabled', 2);
        $this->postJson('/api/admin/cards/disable', ['ids' => [$ids[0]]])->assertOk()->assertJsonPath('disabled', 1);
        $this->assertSame(['disabled', 'unused', 'locked', 'used', 'unused'], Card::orderBy('id')->pluck('status')->all());
    }
}
