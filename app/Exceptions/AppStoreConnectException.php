<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class AppStoreConnectException extends RuntimeException
{
    /**
     * The HTTP status App Store Connect answered with.
     *
     * @var int $status
     */
    public int $status;

    /**
     * The detail of the first error App Store Connect returned.
     *
     * @var string|null $detail
     */
    public ?string $detail;

    /**
     * Create a new exception instance.
     *
     * @param string $message
     * @param int $status
     * @param string|null $detail
     */
    public function __construct(string $message, int $status = 0, ?string $detail = null)
    {
        parent::__construct($message);

        $this->status = $status;
        $this->detail = $detail;
    }

    /**
     * Build an exception from a failed App Store Connect response.
     *
     * @param string $method
     * @param string $path
     * @param Response $response
     *
     * @return static
     */
    public static function fromResponse(string $method, string $path, Response $response): static
    {
        $detail = $response->json('errors.0.detail') ?? $response->json('errors.0.title');
        $associated = collect($response->json('errors.0.meta.associatedErrors') ?? [])
            ->flatten(1)
            ->pluck('detail')
            ->filter()
            ->implode(' ');

        return new static(
            trim(sprintf('App Store Connect %s %s failed with HTTP %d. %s %s', $method, $path, $response->status(), $detail ?? '', $associated)),
            $response->status(),
            $detail,
        );
    }
}
