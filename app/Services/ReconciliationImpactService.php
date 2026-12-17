<?php

namespace App\Services;

use App\Http\Controllers\API\v1\StoreController;
use App\Http\Requests\VerifyReceiptRequest;
use App\Models\ReconciliationRow;
use App\Models\ReconciliationUserImpact;
use App\Models\User;
use AppStoreServerLibrary\AppStoreServerAPIClient\APIException;
use AppStoreServerLibrary\AppStoreServerAPIClient\GetTransactionHistoryVersion;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use RuntimeException;
use Throwable;

class ReconciliationImpactService
{
    /**
     * The most signed transactions verified in one request.
     *
     * @var int
     */
    const int VERIFY_CHUNK = 50;

    /**
     * Apply a person's missing transactions and record the outcome.
     *
     * @param ReconciliationUserImpact $impact
     *
     * @return bool Whether the transactions were applied.
     */
    public function apply(ReconciliationUserImpact $impact): bool
    {
        try {
            $this->applyTransactions($impact);
        } catch (Throwable $exception) {
            logger()->warning('Applying a reconciliation impact failed.', [
                'impact_id' => $impact->id,
                'user_id' => $impact->user_id,
                'error' => $exception->getMessage(),
            ]);

            $impact->update([
                'applied_at' => now(),
                'applied_error' => mb_substr($exception->getMessage(), 0, 255),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Fetch the person's transaction history from Apple and verify it like the app would.
     *
     * @param ReconciliationUserImpact $impact
     *
     * @return void
     * @throws Throwable
     */
    private function applyTransactions(ReconciliationUserImpact $impact): void
    {
        $run = $impact->reconciliationRun;

        if (!$run) {
            throw new RuntimeException('Impact row has no run.');
        }

        $user = User::where('uuid', '=', $impact->user_id)->first();

        if (!$user) {
            throw new RuntimeException('User not found.');
        }

        $anchor = ReconciliationRow::where('reconciliation_run_id', '=', $run->id)
            ->where('user_id', '=', $user->uuid)
            ->where('status', '=', ReconciliationRow::STATUS_MISSING)
            ->where('source', '=', ReconciliationRow::SOURCE_HISTORY)
            ->whereNotNull('original_transaction_id')
            ->value('original_transaction_id');

        if (!$anchor) {
            throw new RuntimeException('No missing-transaction anchor found for user.');
        }

        $signedTransactions = $this->fetchSignedTransactions($anchor, $run->environment);

        if (!empty($signedTransactions)) {
            // Swaps the guard user in memory only.
            $previousUser = auth()->user();
            auth()->setUser($user);

            try {
                foreach (array_chunk($signedTransactions, self::VERIFY_CHUNK) as $chunk) {
                    app(StoreController::class)->verifyReceipt($this->verifyRequest($chunk, $run->environment));
                }
            } finally {
                auth()->setUser($previousUser);
            }

            $user->refresh();
        }

        $impact->update([
            'applied_at' => now(),
            'applied_count' => count($signedTransactions),
            'applied_pro' => (bool) $user->is_pro,
            'applied_plus' => (bool) $user->is_subscribed,
            'applied_error' => null,
        ]);
    }

    /**
     * Every signed transaction in Apple's history of the anchor.
     *
     * @param string      $anchor
     * @param string|null $environment
     *
     * @return string[]
     */
    private function fetchSignedTransactions(string $anchor, ?string $environment): array
    {
        $signedTransactions = [];
        $revision = null;

        do {
            try {
                $response = appStore($environment)->getTransactionHistory(
                    transactionId: $anchor,
                    revision: $revision,
                    version: GetTransactionHistoryVersion::V2,
                );
            } catch (APIException $exception) {
                throw new RuntimeException(sprintf(
                    'Apple getTransactionHistory failed (%d, %s).',
                    $exception->getHttpStatusCode(),
                    $exception->getApiError()?->name ?? 'unknown',
                ), previous: $exception);
            }

            foreach ($response->getSignedTransactions() ?? [] as $signedTransaction) {
                $signedTransactions[] = $signedTransaction;
            }

            $revision = $response->getRevision();
            usleep(100_000);
        } while ($response->getHasMore() === true);

        return $signedTransactions;
    }

    /**
     * A validated verify request holding the signed transactions.
     *
     * @param string[]    $signedTransactions
     * @param string|null $environment
     *
     * @return VerifyReceiptRequest
     */
    private function verifyRequest(array $signedTransactions, ?string $environment): VerifyReceiptRequest
    {
        $parameters = ['transactions' => $signedTransactions];

        if ($environment !== null && $environment !== '') {
            $parameters['environment'] = $environment;
        }

        $request = VerifyReceiptRequest::create(
            uri: '/v1/store/verify',
            method: 'POST',
            parameters: $parameters,
        );
        $request->setContainer(app())->setRedirector(app('redirect'));
        $validator = app(ValidationFactory::class)->make($request->all(), $request->rules());
        $validator->validate();
        $request->setValidator($validator);

        return $request;
    }
}
