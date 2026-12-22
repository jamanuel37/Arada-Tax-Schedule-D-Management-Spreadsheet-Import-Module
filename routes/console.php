<?php
use App\Models\Customers;
use App\Models\User;
use Database\Seeders\ScheduleDPermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

Artisan::command('schedule-d:demo-user {email} {--viewer}', function () {
    if (!app()->environment('local')) {
        $this->error('This command is for isolated local portfolio demonstrations only.');
        return 1;
    }
    $email = $this->argument('email');
    $password = $this->secret('Choose a password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], [
        'email' => 'required|email|max:191|unique:users,email',
        'password' => 'required|string|min:12|max:255|confirmed',
    ]);
    if ($validator->fails()) {
        $this->error('Invalid or existing email, or password does not meet requirements.');
        return 1;
    }
    app(ScheduleDPermissionSeeder::class)->run();
    DB::transaction(function () use ($email, $password) {
        $customer = Customers::create(['company_name' => 'Synthetic Demo Company', 'status' => 'active']);
        $user = User::create(['customer_id' => $customer->id, 'name' => 'Demo User', 'email' => $email, 'password' => $password, 'status' => 'active']);
        // Local-only provisioning, not evidence of real email verification.
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($this->option('viewer') ? 'schedule-d-viewer' : 'schedule-d-manager');
    });
    $this->info('Demo account created. Sign in with the password you supplied.');
    return 0;
})->purpose('Create an isolated local demo account with no default password');

Artisan::command('schedule-d:mail-check {recipient} {--send : Explicitly allow a real SMTP delivery}', function () {
    $recipient = $this->argument('recipient');
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $this->error('Provide a valid test recipient.');
        return 1;
    }
    $mailer = config('mail.default');
    if (!in_array($mailer, ['log', 'array'], true) && !$this->option('send')) {
        $this->error('Real mail transport requires explicit --send.');
        return 1;
    }
    try {
        Mail::raw('Arada Schedule D connectivity check. No tax data is included.', function ($message) use ($recipient) {
            $message->to($recipient)->subject('Schedule D connectivity check');
        });
    } catch (\Throwable $exception) {
        $this->error('Mail transport failed. Check private configuration without exposing credentials.');
        return 1;
    }
    $this->info(in_array($mailer, ['log', 'array'], true) ? 'Local mailer accepted the message; no external delivery attempted.' : 'Transport accepted the message; verify delivery in the recipient inbox.');
    return 0;
})->purpose('Test mail transport without exposing tax data');
