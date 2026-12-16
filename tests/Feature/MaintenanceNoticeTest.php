<?php

namespace Tests\Feature;

use App\Support\StorefrontConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_is_visible_to_the_storefront_without_overwriting_the_regular_notice(): void
    {
        StorefrontConfig::setMany([
            'maintenance_mode' => true,
            'maintenance_message' => '升级中，请稍后再来',
            'site_notice' => '正常营业公告',
        ]);

        $this->getJson('/api/settings/storefront')->assertOk()
            ->assertJsonPath('maintenance_mode', true)
            ->assertJsonPath('maintenance_message', '升级中，请稍后再来');
        $this->getJson('/api/products')->assertStatus(503)
            ->assertJsonPath('message', '升级中，请稍后再来');

        StorefrontConfig::setMany(['maintenance_mode' => false]);
        $this->getJson('/api/settings/storefront')->assertOk()
            ->assertJsonPath('maintenance_mode', false)
            ->assertJsonPath('maintenance_message', '')
            ->assertJsonPath('site_notice', '正常营业公告');
    }
}
