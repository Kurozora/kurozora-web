<?php

namespace App\Http\Requests;

use App\Models\PushSubscription;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Minishlink\WebPush\ContentEncoding;

class CreatePushSubscriptionRequest extends FormRequest
{
    /**
     * The hosts of the push services browsers subscribe with.
     *
     * @var array
     */
    const array PUSH_SERVICE_HOSTS = [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'web.push.apple.com',
        '*.notify.windows.com',
    ];

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['bail', 'required', 'string', 'url:https', 'max:' . PushSubscription::ENDPOINT_MAX_LENGTH, function (string $attribute, string $value, Closure $fail) {
                if (!Str::is(self::PUSH_SERVICE_HOSTS, parse_url($value, PHP_URL_HOST))) {
                    $fail('validation.url')->translate();
                }
            }],
            'keys.p256dh' => ['bail', 'required', 'string', 'max:255'],
            'keys.auth' => ['bail', 'required', 'string', 'max:255'],
            'contentEncoding' => ['bail', 'required', Rule::enum(ContentEncoding::class)],
        ];
    }
}
