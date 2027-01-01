<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class PaymentMethodTest extends TestCase
{
    use RefreshDatabase, Scenario;

    public function test_what_the_admin_changes_is_what_the_pricing_page_gets(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $new = ['name' => 'نقداً', 'name_en' => 'Cash', 'is_available' => false, 'sort_order' => 9];
        $id = $this->postJson('/api/admin/payment-methods', $new)->assertCreated()->json('payment_method.id');

        $this->putJson("/api/admin/payment-methods/{$id}", ['is_available' => true] + $new)->assertOk();

        $this->getJson('/api/site/pricing')
            ->assertJsonCount(4, 'payment_methods')
            ->assertJsonPath('payment_methods.3.name_en', 'Cash')
            ->assertJsonPath('payment_methods.3.is_available', true);

        $this->deleteJson("/api/admin/payment-methods/{$id}")->assertOk();
        $this->getJson('/api/site/pricing')->assertJsonCount(3, 'payment_methods');

        $this->assertDatabaseHas('admin_logs', ['action' => 'payment_method.destroy', 'subject_label' => 'نقداً']);
    }

    public function test_the_same_name_cannot_be_used_twice(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/admin/payment-methods', ['name' => 'بطاقة بنكية', 'name_en' => 'Card', 'is_available' => true, 'sort_order' => 1])
            ->assertUnprocessable();
    }
}
