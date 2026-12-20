<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_open_order_details_from_the_orders_list(): void
    {
        $admin = User::factory()->admin()->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-DETAILS1234',
            'customer_email' => 'customer@example.com',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Blue Silk Suit',
            'variant' => 'M / Blue',
            'quantity' => 1,
            'unit_price' => 2499.00,
            'line_total' => 2499.00,
        ]);

        $listResponse = $this->actingAs($admin)->get(route('admin.orders.index'));

        $listResponse->assertOk()
            ->assertSee(route('admin.orders.show', $order), false)
            ->assertSee('View details');

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertViewIs('admin.orders.show')
            ->assertSee('GNW-DETAILS1234')
            ->assertSee('Asha Sharma')
            ->assertSee('Blue Silk Suit')
            ->assertSee('17 Market Road, Noida, 201301');
    }

    public function test_cashier_cannot_open_admin_order_details(): void
    {
        $cashier = User::factory()->cashierAt(Store::factory()->create())->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-PRIVATE1234',
            'customer_email' => 'customer@example.com',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'pending',
            'subtotal' => 100.00,
            'total' => 100.00,
        ]);

        $this->actingAs($cashier)
            ->get(route('admin.orders.show', $order))
            ->assertForbidden();
    }
}
