<?php
namespace Tests\Feature;
use Tests\TestCase;
class MailCheckTest extends TestCase
{
    public function test_local_mail_check_uses_array_transport(): void
    {
        config(['mail.default' => 'array']);
        $this->artisan('schedule-d:mail-check', ['recipient' => 'test@example.test'])->assertSuccessful();
    }

    public function test_live_transport_requires_explicit_send(): void
    {
        config(['mail.default' => 'smtp']);
        $this->artisan('schedule-d:mail-check', ['recipient' => 'test@example.test'])->assertFailed();
    }
}
