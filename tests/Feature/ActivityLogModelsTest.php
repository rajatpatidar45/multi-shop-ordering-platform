<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Shop;
use App\Models\User;
use App\Utils\AppSettingKeys;
use App\Utils\Constants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_create_update_delete_are_logged_with_causer(): void
    {
        $shop = Shop::query()->create([
            'name' => 'Log Shop',
            'email' => 'shop@example.com',
            'is_active' => true,
            'domain_host' => 'log-shop.test',
            'domain_url' => 'https://log-shop.test',
        ]);

        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => Constants::USER_TYPE_SUPER_ADMIN,
        ]);

        $this->actingAs($admin);

        $category = Category::query()->create([
            'shop_id' => $shop->id,
            'name' => 'Fruit',
            'is_active' => true,
        ]);

        $category->update([
            'name' => 'Fresh Fruit',
        ]);

        $category->delete();

        $logs = ActivityLog::query()
            ->where('subject_type', Category::class)
            ->where('subject_id', $category->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $logs);
        $this->assertSame('created', $logs[0]->event);
        $this->assertSame('updated', $logs[1]->event);
        $this->assertSame('deleted', $logs[2]->event);

        $this->assertSame(User::class, $logs[0]->causer_type);
        $this->assertSame($admin->id, (int) $logs[0]->causer_id);
        $this->assertSame($shop->id, (int) $logs[0]->shop_id);
        $this->assertSame('Fruit', data_get($logs[1]->properties, 'old.name'));
        $this->assertSame('Fresh Fruit', data_get($logs[1]->properties, 'attributes.name'));
    }

    public function test_app_setting_sensitive_values_are_masked_in_activity_logs(): void
    {
        $shop = Shop::query()->create([
            'name' => 'Sensitive Shop',
            'email' => 'sensitive@example.com',
            'is_active' => true,
            'domain_host' => 'sensitive-shop.test',
            'domain_url' => 'https://sensitive-shop.test',
        ]);

        $setting = AppSetting::query()->create([
            'shop_id' => $shop->id,
            'key' => AppSettingKeys::SHOP_STRIPE_SECRET_KEY,
            'value' => 'sk_test_123',
        ]);

        $setting->update([
            'value' => 'sk_test_456',
        ]);

        $logs = ActivityLog::query()
            ->where('subject_type', AppSetting::class)
            ->where('subject_id', $setting->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $logs);
        $this->assertSame($shop->id, (int) $logs[0]->shop_id);
        $this->assertSame('***', data_get($logs[0]->properties, 'attributes.value'));
        $this->assertSame('***', data_get($logs[1]->properties, 'old.value'));
        $this->assertSame('***', data_get($logs[1]->properties, 'attributes.value'));
    }
}
