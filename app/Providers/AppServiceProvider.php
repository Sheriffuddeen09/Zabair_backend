<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Generate the password reset URL.
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return url('/reset-password/' . $token . '?' . http_build_query([
                'email' => $user->getEmailForPasswordReset(),
            ]));
        });

        // Customize Laravel's default password reset email.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url('/reset-password/' . $token . '?' . http_build_query([
                'email' => $notifiable->getEmailForPasswordReset(),
            ]));

            return (new MailMessage)
                ->subject('Reset Your Zubair Bank Password')
                ->greeting('Hello!')
                ->line('We received a request to reset your Zubair Bank password.')
                ->action('Reset My Password', $url)
                ->line('This password reset link expires in 60 minutes.')
                ->line('If you did not request this password reset, you can safely ignore this email.')
                ->salutation('Zubair Bank Security Team');
        });
    }
}