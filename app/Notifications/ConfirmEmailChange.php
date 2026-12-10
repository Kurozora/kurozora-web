<?php

namespace App\Notifications;

use App\Services\EmailChangeService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class ConfirmEmailChange extends Notification
{
    /**
     * The email address the user is changing to.
     *
     * @var string
     */
    private string $newEmail;

    /**
     * Create a new notification instance.
     *
     * @param string $newEmail
     */
    public function __construct(string $newEmail)
    {
        $this->newEmail = $newEmail;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param object $notifiable
     *
     * @return array
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param object $notifiable
     *
     * @return MailMessage
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'email.change.confirm',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'address' => EmailChangeService::CurrentAddress,
                'hash' => sha1($this->newEmail),
            ]
        );

        return (new MailMessage)
            ->subject(__('Confirm your new :x email address', ['x' => config('app.name')]))
            ->line(__('You asked to change the email address of your :x account to :email. Click the button below to confirm it was you.', ['x' => config('app.name'), 'email' => $this->newEmail]))
            ->action(__('Confirm Email Change'), $url)
            ->line(__('Your email address changes once you also open the link sent to :email.', ['email' => $this->newEmail]))
            ->line(__('If you didn’t ask for this, ignore this email and your email address stays the same. Someone may know your password, so consider changing it.'))
            ->salutation(__(':x Support', ['x' => config('app.name')]));
    }
}
