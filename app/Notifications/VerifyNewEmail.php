<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\EmailChangeService;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyNewEmail extends Notification
{
    /**
     * The user changing their email address.
     *
     * @var User
     */
    private User $user;

    /**
     * The email address the user is changing to.
     *
     * @var string
     */
    private string $newEmail;

    /**
     * Create a new notification instance.
     *
     * @param User   $user
     * @param string $newEmail
     */
    public function __construct(User $user, string $newEmail)
    {
        $this->user = $user;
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
                'id' => $this->user->getKey(),
                'address' => EmailChangeService::NewAddress,
                'hash' => sha1($this->newEmail),
            ]
        );

        return (new MailMessage)
            ->subject(__('Verify your new :x email address', ['x' => config('app.name')]))
            ->line(__(':x asked to use this email address for their :y account. Click the button below to verify it belongs to you.', ['x' => $this->user->username, 'y' => config('app.name')]))
            ->action(__('Verify Email Address'), $url)
            ->line(__('The email address changes once the change is also confirmed from the account’s current email address.'))
            ->line(__('If you didn’t ask for this, you can ignore this email.'))
            ->salutation(__(':x Support', ['x' => config('app.name')]));
    }
}
