<?php

namespace App\Jobs;

use App\Mail\UserPasswordSetupMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendUserPasswordSetupEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public User $user
    ) {}

    public function handle(): void
    {
        // Generate password reset token
        $token = Password::broker()->createToken($this->user);

        // Generate reset URL
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $this->user->email,
        ]);

        // Send custom email
        Mail::to($this->user->email)
            ->send(
                new UserPasswordSetupMail(
                    $this->user,
                    $resetUrl,
                    config('auth.passwords.users.expire')
                )
            );
    }
}
