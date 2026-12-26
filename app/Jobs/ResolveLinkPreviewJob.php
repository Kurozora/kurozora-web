<?php

namespace App\Jobs;

use App\Services\LinkPreviewService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ResolveLinkPreviewJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    /**
     * The URL to resolve a link preview for.
     *
     * @var string
     */
    protected string $url;

    /**
     * Create a new job instance.
     *
     * @param string $url
     *
     * @return void
     */
    public function __construct(string $url)
    {
        $this->url = $url;
    }

    /**
     * Execute the job.
     */
    public function handle(LinkPreviewService $service): void
    {
        try {
            $service->resolve($this->url);
        } catch (Throwable $e) {
            Log::warning('Failed to resolve link preview.', ['url' => $this->url, 'exception' => $e->getMessage()]);
        }
    }
}
