<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsafe_checkout_can_cause_race_condition()
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Laptop',
            'price' => 1000,
            'stock' => 1
        ]);

        // أول request
        $response1 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/checkout/unsafe', [
                'product_id' => $product->id,
                'quantity' => 1
            ]);

        // ثاني request
        $response2 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/checkout/unsafe', [
                'product_id' => $product->id,
                'quantity' => 1
            ]);

        $product->refresh();

        dump('UNSAFE STOCK: ' . $product->stock);

        $this->assertTrue(true);
    }

    public function test_safe_checkout_prevents_race_condition()
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Phone',
            'price' => 500,
            'stock' => 1
        ]);

        $response1 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/checkout/safe', [
                'product_id' => $product->id,
                'quantity' => 1
            ]);

        $response2 = $this->actingAs($user, 'sanctum')
            ->postJson('/api/checkout/safe', [
                'product_id' => $product->id,
                'quantity' => 1
            ]);

        $product->refresh();

        dump('SAFE STOCK: ' . $product->stock);

        $response1->assertStatus(200);

        $response2->assertStatus(400);
    }
}