<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Support\Security\PycRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatewayConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_sms_email_paystack_and_hubtel_configs_without_errors(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create([
            'status' => 'active',
            'must_change_password' => false,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole(PycRole::SuperAdministrator->value);

        $this->actingAs($admin)
            ->post(route('communications.gateway.sms'), [
                'sms_enabled' => '1',
                'sms_endpoint' => 'https://developers.hubtel.com/sandbox/v1/messages/send',
                'sms_method' => 'POST',
                'sms_auth_type' => 'basic',
                'sms_basic_username' => 'z5ozaudv',
                'sms_basic_password' => 'sk_test_secret_123',
                'sms_sender_id' => 'SCC-PYC',
                'sms_encoding' => 'json',
                'sms_recipient_field' => 'To',
                'sms_message_field' => 'Content',
                'sms_sender_field' => 'From',
            ])
            ->assertRedirect(route('communications.index'))
            ->assertSessionHas('status');

        $this->assertSame('https://developers.hubtel.com/sandbox/v1/messages/send', config('notifications.sms.generic_http.endpoint'));
        $this->assertSame('z5ozaudv', config('notifications.sms.generic_http.basic_username'));

        $this->actingAs($admin)
            ->post(route('communications.gateway.email'), [
                'email_enabled' => '1',
                'mail_mailer' => 'smtp',
                'mail_host' => 'smtp.resend.com',
                'mail_port' => 587,
                'mail_scheme' => 'smtp',
                'mail_username' => 'resend',
                'mail_password' => 're_test_123',
                'mail_from_address' => 'noreply@stceciliapyc.org',
                'mail_from_name' => 'St. Cecilia CYC',
                'mail_reply_to' => 'secretary@stceciliapyc.org',
            ])
            ->assertRedirect(route('communications.index'))
            ->assertSessionHas('status');

        $this->assertSame('smtp.resend.com', config('mail.mailers.smtp.host'));

        $this->actingAs($admin)
            ->post(route('communications.gateway.paystack'), [
                'paystack_enabled' => '1',
                'paystack_public_key' => 'pk_test_abc',
                'paystack_secret_key' => 'sk_test_xyz',
                'paystack_base_url' => 'https://api.paystack.co',
            ])
            ->assertRedirect(route('communications.index'))
            ->assertSessionHas('status');

        $this->assertSame('pk_test_abc', config('pyc.payments.paystack.public_key'));

        $this->actingAs($admin)
            ->post(route('communications.gateway.hubtel'), [
                'active_payment_gateway' => 'hubtel',
                'hubtel_enabled' => '1',
                'hubtel_api_id' => 'z5ozaudv',
                'hubtel_api_secret' => 'sk_test_hubtel_123',
                'hubtel_merchant_account' => '2017366',
                'hubtel_base_url' => 'https://developers.hubtel.com/sandbox',
                'hubtel_status_base_url' => 'https://developers.hubtel.com/sandbox',
            ])
            ->assertRedirect(route('communications.index'))
            ->assertSessionHas('status');

        $this->assertSame('hubtel', config('pyc.payments.gateway'));
        $this->assertSame('2017366', config('pyc.payments.hubtel.merchant_account'));
    }
}
