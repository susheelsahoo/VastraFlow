<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_open_order_details_from_the_orders_list(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->registered()->create([
            'phone' => '+91 90000 00001',
        ]);
        $order = Order::query()->create([
            'order_number' => 'GNW-DETAILS1234',
            'customer_id' => $customer->getKey(),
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
            ->assertSee('+91 90000 00001')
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

    public function test_shipping_order_sends_one_whatsapp_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([
                'sent' => [['index' => 0, 'messageId' => 'test-message-id']],
            ], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $store = Store::factory()->create(['is_active' => true]);
        $variant = ProductVariant::factory()->create();
        $inventory = Inventory::factory()->for($store)->for($variant, 'variant')->create([
            'quantity_on_hand' => 3,
            'quantity_reserved' => 1,
        ]);
        $order = Order::query()->create([
            'order_number' => 'GNW-COMPLETE123',
            'store_id' => $store->getKey(),
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9910571209',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'processing',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);
        $item = OrderItem::query()->create([
            'order_id' => $order->getKey(),
            'product_variant_id' => $variant->getKey(),
            'product_name' => 'Blue Silk Suit',
            'variant' => 'M / Blue',
            'quantity' => 1,
            'unit_price' => 2499.00,
            'line_total' => 2499.00,
        ]);
        InventoryReservation::query()->create([
            'order_id' => $order->getKey(),
            'order_item_id' => $item->getKey(),
            'inventory_id' => $inventory->getKey(),
            'quantity' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), [
                'status' => 'shipped',
                'tracking_number' => 'TRACK123',
            ])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertNull($order->fresh()->completed_at);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->getKey(),
            'status' => 'shipped',
            'tracking_number' => 'TRACK123',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), ['status' => 'shipped'])
            ->assertRedirect(route('admin.orders.index'));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request['chatId'] === '919910571209@c.us'
            && str_contains($request['text'], 'order GNW-COMPLETE123 has shipped with tracking number TRACK123'));
    }

    public function test_cancelling_order_sends_whatsapp_status_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-CANCEL1234',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '+91 90000 00001',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'confirmed',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('cancelled', $order->fresh()->status);
        Http::assertSent(fn (Request $request): bool => $request['chatId'] === '919000000001@c.us'
            && str_contains($request['text'], 'order GNW-CANCEL1234 has been cancelled'));
    }

    public function test_starting_order_processing_sends_whatsapp_status_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $store = Store::factory()->create(['is_active' => true]);
        $order = Order::query()->create([
            'order_number' => 'GNW-PROCESS123',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9910571209',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'confirmed',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), [
                'status' => 'processing',
                'store_id' => $store->getKey(),
            ])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('processing', $order->fresh()->status);
        Http::assertSent(fn (Request $request): bool => $request['chatId'] === '919910571209@c.us'
            && str_contains($request['text'], 'order GNW-PROCESS123 is now being processed'));
    }

    public function test_delivering_shipped_order_sends_whatsapp_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-DELIVER123',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9910571209',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'shipped',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);
        Shipment::query()->create([
            'order_id' => $order->getKey(),
            'tracking_number' => 'TRACK123',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), ['status' => 'delivered'])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->getKey(),
            'status' => 'delivered',
        ]);
        Http::assertSent(fn (Request $request): bool => str_contains($request['text'], 'order GNW-DELIVER123 has been delivered'));
    }

    public function test_confirming_pending_order_sends_whatsapp_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-CONFIRM123',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9910571209',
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

        $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->patch(route('admin.orders.update', $order), ['status' => 'confirmed'])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('confirmed', $order->fresh()->status);
        Http::assertSent(fn (Request $request): bool => str_contains($request['text'], 'order GNW-CONFIRM123 has been confirmed'));
    }

    public function test_admin_can_resend_current_order_status_notification(): void
    {
        config([
            'services.openwa.endpoint' => 'http://localhost:2785/api/sessions/',
            'services.openwa.api_key' => 'test-openwa-key',
            'services.openwa.session_id' => 'test-session',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'localhost:2785/api/sessions/test-session/messages/send-text' => Http::response([], 201),
        ]);

        $admin = User::factory()->admin()->create();
        $order = Order::query()->create([
            'order_number' => 'GNW-RESEND123',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '9910571209',
            'first_name' => 'Asha',
            'last_name' => 'Sharma',
            'address' => '17 Market Road',
            'city' => 'Noida',
            'postal_code' => '201301',
            'delivery_method' => 'prepaid',
            'status' => 'shipped',
            'subtotal' => 2499.00,
            'total' => 2499.00,
        ]);
        Shipment::query()->create([
            'order_id' => $order->getKey(),
            'tracking_number' => 'TRACK456',
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.notify-status', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success', 'WhatsApp notification sent for the current order status.');

        Http::assertSent(fn (Request $request): bool => $request['chatId'] === '919910571209@c.us'
            && str_contains($request['text'], 'order GNW-RESEND123 has shipped with tracking number TRACK456'));
    }
}
