<?php

namespace App\Jobs;

use App\Repositories\Contracts\AuthTokenRepositoryInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CleanupExpiredAuthTokens implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public int $maxException = 1;

    public function __construct(
        ?int $batchSize = null,
    ) {}

    public function handle(AuthTokenRepositoryInterface $repository): void
    {
        try {
            $deleted = $repository->cleanupExpiredTokens($this->batchSize);
            Log::info('Clean up expired auth tokens', [
                'deleted_count' => $deleted,
                'batch_size' => $this->batchSize,
                'job_id' => $this->job->getJobId(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to clean up expired auth tokens', [
                'error' => $e->getMessage(),
                'job_id' => $this->job->getJobId(),
            ]);

            if ($this->attempts() < $this->tries) {
                $this->release(60);

                return;
            }
            $this->fail($e);
        }
    }

    public function failed(\Exception $exception): void
    {
        Log::error('CleanupExpiredAuthTokens job failed', [
            'error' => $exception->getMessage(),
            'job_id' => $this->job->getJobId(),
        ]);
    }
}
