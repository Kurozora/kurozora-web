<?php

namespace App\Services;

use App\Exceptions\AppStoreConnectException;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class AppStoreConnectService
{
    /**
     * The root of the App Store Connect API.
     *
     * @var string
     */
    protected string $baseUrl = 'https://api.appstoreconnect.apple.com';

    /**
     * The audience every App Store Connect token is minted for.
     *
     * @var string
     */
    protected string $audience = 'appstoreconnect-v1';

    /**
     * The lifetime of a minted token in seconds.
     *
     * @var int
     */
    protected int $tokenTtl = 1200;

    /**
     * The window before expiry in which a held token is discarded.
     *
     * @var int
     */
    protected int $tokenRefreshMargin = 60;

    /**
     * The seconds to wait before replaying a throttled call.
     *
     * @var int
     */
    protected int $rateLimitBackoff = 5;

    /**
     * The App Store Connect credentials.
     *
     * @var array
     */
    protected array $config;

    /**
     * The token held between calls.
     *
     * @var string|null
     */
    protected ?string $token = null;

    /**
     * The UNIX timestamp the held token expires at.
     *
     * @var int
     */
    protected int $tokenExpiresAt = 0;

    /**
     * Create a new App Store Connect service instance.
     *
     * @throws ServiceUnavailableHttpException
     */
    public function __construct()
    {
        $this->config = config('services.apple.connect');

        $missing = array_filter(
            ['issuer_id', 'key_id', 'private_key', 'app_id'],
            fn (string $key): bool => empty($this->config[$key])
        );

        if ($missing) {
            logger()->error('App Store Connect API client is not configured.', ['missing' => array_values($missing)]);

            throw new ServiceUnavailableHttpException(null, 'App Store Connect service unavailable.');
        }
    }

    /**
     * List every in-app event belonging to the app.
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    public function listAppEvents(): array
    {
        $response = $this->request('GET', '/v1/apps/' . $this->config['app_id'] . '/appEvents');

        return $response['data'] ?? [];
    }

    /**
     * Create an in-app event from the given App Store Connect attributes.
     *
     * @param array $attributes
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    public function createAppEvent(array $attributes): array
    {
        $response = $this->request('POST', '/v1/appEvents', [
            'data' => [
                'type' => 'appEvents',
                'attributes' => $attributes,
                'relationships' => [
                    'app' => [
                        'data' => [
                            'type' => 'apps',
                            'id' => (string) $this->config['app_id'],
                        ],
                    ],
                ],
            ],
        ]);

        return $response['data'] ?? [];
    }

    /**
     * Create one locale's copy for an in-app event.
     *
     * @param string $eventId
     * @param string $locale
     * @param string $name
     * @param string $shortDescription
     * @param string $longDescription
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    public function createAppEventLocalization(string $eventId, string $locale, string $name, string $shortDescription, string $longDescription): array
    {
        $response = $this->request('POST', '/v1/appEventLocalizations', [
            'data' => [
                'type' => 'appEventLocalizations',
                'attributes' => [
                    'locale' => $locale,
                    'name' => $name,
                    'shortDescription' => $shortDescription,
                    'longDescription' => $longDescription,
                ],
                'relationships' => [
                    'appEvent' => [
                        'data' => [
                            'type' => 'appEvents',
                            'id' => $eventId,
                        ],
                    ],
                ],
            ],
        ]);

        return $response['data'] ?? [];
    }

    /**
     * Upload one event asset to a localization and mark it committed.
     *
     * @param string $localizationId
     * @param string $assetType
     * @param string $absolutePath
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    public function uploadAppEventScreenshot(string $localizationId, string $assetType, string $absolutePath): array
    {
        $contents = @file_get_contents($absolutePath);

        if ($contents === false) {
            throw new AppStoreConnectException(sprintf('Event asset "%s" is unreadable.', $absolutePath));
        }

        $reservation = $this->reserveAppEventScreenshot($localizationId, $assetType, basename($absolutePath), strlen($contents));

        $screenshotId = $reservation['id'] ?? null;

        if (empty($screenshotId)) {
            throw new AppStoreConnectException('App Store Connect reserved no screenshot id.');
        }

        $this->putAppEventScreenshotChunks($reservation['attributes']['uploadOperations'] ?? [], $contents);

        return $this->commitAppEventScreenshot($screenshotId, md5($contents));
    }

    /**
     * Submit an in-app event to App Review.
     *
     * @param string $eventId
     * @param string $platform
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    public function submitAppEvent(string $eventId, string $platform = 'IOS'): array
    {
        $submission = $this->request('POST', '/v1/reviewSubmissions', [
            'data' => [
                'type' => 'reviewSubmissions',
                'attributes' => [
                    'platform' => $platform,
                ],
                'relationships' => [
                    'app' => [
                        'data' => [
                            'type' => 'apps',
                            'id' => (string) $this->config['app_id'],
                        ],
                    ],
                ],
            ],
        ]);

        $submissionId = $submission['data']['id'] ?? null;

        if (empty($submissionId)) {
            throw new AppStoreConnectException('App Store Connect returned no review submission id.');
        }

        $this->request('POST', '/v1/reviewSubmissionItems', [
            'data' => [
                'type' => 'reviewSubmissionItems',
                'relationships' => [
                    'reviewSubmission' => [
                        'data' => [
                            'type' => 'reviewSubmissions',
                            'id' => $submissionId,
                        ],
                    ],
                    'appEvent' => [
                        'data' => [
                            'type' => 'appEvents',
                            'id' => $eventId,
                        ],
                    ],
                ],
            ],
        ]);

        $submitted = $this->request('PATCH', '/v1/reviewSubmissions/' . $submissionId, [
            'data' => [
                'type' => 'reviewSubmissions',
                'id' => $submissionId,
                'attributes' => [
                    'submitted' => true,
                ],
            ],
        ]);

        return $submitted['data'] ?? [];
    }

    /**
     * Reserve an upload slot for one event asset.
     *
     * @param string $localizationId
     * @param string $assetType
     * @param string $fileName
     * @param int $fileSize
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    protected function reserveAppEventScreenshot(string $localizationId, string $assetType, string $fileName, int $fileSize): array
    {
        $response = $this->request('POST', '/v1/appEventScreenshots', [
            'data' => [
                'type' => 'appEventScreenshots',
                'attributes' => [
                    'fileName' => $fileName,
                    'fileSize' => $fileSize,
                    'appEventAssetType' => $assetType,
                ],
                'relationships' => [
                    'appEventLocalization' => [
                        'data' => [
                            'type' => 'appEventLocalizations',
                            'id' => $localizationId,
                        ],
                    ],
                ],
            ],
        ]);

        return $response['data'] ?? [];
    }

    /**
     * Push every reserved chunk to the url Apple handed back.
     *
     * @param array $uploadOperations
     * @param string $contents
     *
     * @return void
     *
     * @throws AppStoreConnectException
     */
    protected function putAppEventScreenshotChunks(array $uploadOperations, string $contents): void
    {
        if (empty($uploadOperations)) {
            throw new AppStoreConnectException('App Store Connect reserved no upload operations.');
        }

        foreach ($uploadOperations as $operation) {
            $headers = [];

            foreach ($operation['requestHeaders'] ?? [] as $header) {
                $headers[$header['name']] = $header['value'];
            }

            $chunk = substr($contents, (int) ($operation['offset'] ?? 0), (int) ($operation['length'] ?? strlen($contents)));

            $response = Http::withHeaders($headers)
                ->timeout(120)
                ->withBody($chunk, $headers['Content-Type'] ?? 'application/octet-stream')
                ->send($operation['method'] ?? 'PUT', $operation['url']);

            if ($response->failed()) {
                throw AppStoreConnectException::fromResponse($operation['method'] ?? 'PUT', 'uploadOperation', $response);
            }
        }
    }

    /**
     * Mark a reserved asset as fully uploaded.
     *
     * @param string $screenshotId
     * @param string $checksum
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    protected function commitAppEventScreenshot(string $screenshotId, string $checksum): array
    {
        $response = $this->request('PATCH', '/v1/appEventScreenshots/' . $screenshotId, [
            'data' => [
                'type' => 'appEventScreenshots',
                'id' => $screenshotId,
                'attributes' => [
                    'uploaded' => true,
                    'sourceFileChecksum' => $checksum,
                ],
            ],
        ]);

        return $response['data'] ?? [];
    }

    /**
     * Call the App Store Connect API with one replay on a throttled answer.
     *
     * @param string $method
     * @param string $path
     * @param array $payload
     *
     * @return array
     *
     * @throws AppStoreConnectException
     */
    protected function request(string $method, string $path, array $payload = []): array
    {
        $response = $this->send($method, $path, $payload);

        if ($response->status() === 429) {
            sleep($this->rateLimitBackoff);

            $response = $this->send($method, $path, $payload);
        }

        if ($response->failed()) {
            throw AppStoreConnectException::fromResponse($method, $path, $response);
        }

        return $response->json() ?? [];
    }

    /**
     * Perform one authenticated call against the App Store Connect API.
     *
     * @param string $method
     * @param string $path
     * @param array $payload
     *
     * @return Response
     */
    protected function send(string $method, string $path, array $payload): Response
    {
        $request = Http::baseUrl($this->baseUrl)
            ->withToken($this->token())
            ->acceptJson()
            ->timeout(30);

        $option = in_array(strtoupper($method), ['GET', 'HEAD', 'DELETE'], true) ? 'query' : 'json';

        return $request->send($method, $path, empty($payload) ? [] : [$option => $payload]);
    }

    /**
     * Mint a short-lived App Store Connect API token.
     *
     * @return string
     */
    protected function token(): string
    {
        if ($this->token !== null && $this->tokenExpiresAt - $this->tokenRefreshMargin > time()) {
            return $this->token;
        }

        $issuedAt = time();
        $this->tokenExpiresAt = $issuedAt + $this->tokenTtl;

        $this->token = JWT::encode([
            'iss' => $this->config['issuer_id'],
            'iat' => $issuedAt,
            'exp' => $this->tokenExpiresAt,
            'aud' => $this->audience,
        ], $this->config['private_key'], 'ES256', $this->config['key_id']);

        return $this->token;
    }
}
