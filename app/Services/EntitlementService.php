<?php

namespace App\Services;

use App\Models\ConsumablePurchase;
use App\Models\User;
use App\Models\UserEntitlement;
use App\Models\UserReceipt;
use App\Models\UserReceiptTransaction;
use AppStoreServerLibrary\Models\OfferDiscountType;
use DB;
use Illuminate\Support\Collection;

final class EntitlementService
{
    public const string SOURCE_APPLE_RECEIPT = 'apple_receipt';

    /**
     * Recompute the user's entitlements and return their Pro and Kurozora+ status.
     *
     * @return array{pro: bool, plus: bool}
     */
    public static function recompute(User $user): array
    {
        $computed = self::compute($user);

        self::persist($user, $computed);

        return [
            'pro' => (bool) $user->is_pro,
            'plus' => (bool) $user->is_subscribed,
        ];
    }

    /**
     * Compute the user's Apple-receipt-backed entitlement state.
     *
     * @param  Collection<int, UserReceipt>|null  $userReceipts
     * @param  Collection<int, UserReceiptTransaction>|null  $userReceiptTransactions
     * @param  Collection<int, ConsumablePurchase>|null  $consumablePurchases
     * @return array{candidates: array<string, array{expires_at: ?\Illuminate\Support\Carbon, source_id: string}>, pro: bool, plus: bool, receipt_states: array<string, array{expires_at: ?\Illuminate\Support\Carbon, is_subscribed: bool}>}
     */
    public static function compute(
        User $user,
        ?Collection $userReceipts = null,
        ?Collection $userReceiptTransactions = null,
        ?Collection $consumablePurchases = null,
    ): array {
        $userReceipts ??= UserReceipt::with('storeProduct')
            ->where('user_id', $user->uuid)
            ->get();

        $userReceiptTransactions ??= UserReceiptTransaction::where('user_id', $user->uuid)->get();

        $consumablePurchases ??= ConsumablePurchase::with('storeProduct')
            ->where('user_id', $user->uuid)
            ->get();

        $revokedTransactionIDs = $userReceiptTransactions
            ->whereNotNull('revoked_at')
            ->pluck('transaction_id')
            ->flip();

        $consumablePurchases = $consumablePurchases->filter(
            fn (ConsumablePurchase $p) => $p->revoked_at === null
                && !isset($revokedTransactionIDs[$p->transaction_id])
        );

        $transactionsByOriginal = $userReceiptTransactions->groupBy('original_transaction_id');

        $candidates = [];
        $receiptStates = [];

        foreach ($userReceipts as $userReceipt) {
            $receiptTransactions = $transactionsByOriginal->get($userReceipt->original_transaction_id) ?? collect();

            $latestTransaction = $receiptTransactions
                ->sortByDesc(fn (UserReceiptTransaction $tx) => $tx->expires_at?->getTimestamp() ?? PHP_INT_MIN)
                ->first();

            if (!$latestTransaction) {
                continue;
            }

            $inGracePeriod = $userReceipt->grace_period_expires_date !== null
                && $userReceipt->grace_period_expires_date->isFuture();

            $active = !$latestTransaction->revoked_at && (
                $latestTransaction->expires_at === null
                || $latestTransaction->expires_at->isFuture()
                || $inGracePeriod
            );

            $receiptStates[$userReceipt->original_transaction_id] = [
                'expires_at' => $latestTransaction->expires_at,
                'is_subscribed' => $active,
            ];

            $storeProduct = $userReceipt->storeProduct;
            if (!$storeProduct) {
                continue;
            }

            $hasPaidTransaction = $receiptTransactions->contains(
                fn (UserReceiptTransaction $tx) => !$tx->is_trial_period
                    && $tx->offer_discount_type !== OfferDiscountType::FREE_TRIAL->value
                    && !$tx->revoked_at
            );

            foreach ($storeProduct->entitlements ?? [] as $key) {
                if ($key === 'pro') {
                    if (!$hasPaidTransaction && !$active) {
                        continue;
                    }
                    $candidateExpiresAt = $hasPaidTransaction ? null : $latestTransaction->expires_at;
                } else {
                    if (!$active) {
                        continue;
                    }
                    $candidateExpiresAt = $latestTransaction->expires_at;
                }

                if (!isset($candidates[$key])) {
                    $candidates[$key] = [
                        'expires_at' => $candidateExpiresAt,
                        'source_id' => $userReceipt->original_transaction_id,
                    ];
                    continue;
                }

                $existing = $candidates[$key]['expires_at'];

                if ($existing === null) {
                    continue;
                }

                if ($candidateExpiresAt === null || $candidateExpiresAt->gt($existing)) {
                    $candidates[$key] = [
                        'expires_at' => $candidateExpiresAt,
                        'source_id' => $userReceipt->original_transaction_id,
                    ];
                }
            }
        }

        foreach ($consumablePurchases as $purchase) {
            $storeProduct = $purchase->storeProduct;
            if (!$storeProduct) {
                continue;
            }

            foreach ($storeProduct->entitlements ?? [] as $key) {
                $candidates[$key] = [
                    'expires_at' => null,
                    'source_id' => $purchase->transaction_id,
                ];
            }
        }

        $keys = array_keys($candidates);

        return [
            'candidates' => $candidates,
            'pro' => in_array('pro', $keys, true),
            'plus' => in_array('plus', $keys, true),
            'receipt_states' => $receiptStates,
        ];
    }

    /**
     * Persist the result of compute().
     *
     * @param  array{candidates: array<string, array{expires_at: ?\Illuminate\Support\Carbon, source_id: string}>, pro: bool, plus: bool, receipt_states: array<string, array{expires_at: ?\Illuminate\Support\Carbon, is_subscribed: bool}>}  $computed
     */
    public static function persist(User $user, array $computed): void
    {
        foreach ($computed['receipt_states'] as $originalTransactionID => $state) {
            UserReceipt::where('user_id', $user->uuid)
                ->where('original_transaction_id', $originalTransactionID)
                ->update([
                    'expires_at' => $state['expires_at'],
                    'is_subscribed' => $state['is_subscribed'],
                ]);
        }

        $finalKeys = [];

        foreach ($computed['candidates'] as $key => $data) {
            // Preserve granted_at across recomputes; only stamp it on the initial grant.
            $entitlement = UserEntitlement::firstOrNew([
                'user_id' => $user->uuid,
                'key' => $key,
            ]);

            $entitlement->source_type = self::SOURCE_APPLE_RECEIPT;
            $entitlement->source_id = $data['source_id'];
            $entitlement->expires_at = $data['expires_at'];

            if (!$entitlement->exists) {
                $entitlement->granted_at = now();
            }

            $entitlement->save();

            $finalKeys[] = $key;
        }

        UserEntitlement::where('user_id', $user->uuid)
            ->where('source_type', self::SOURCE_APPLE_RECEIPT)
            ->whereNotIn('key', $finalKeys)
            ->delete();

        self::refreshFlags($user);

        User::where('parent_id', '=', $user->id)
            ->get()
            ->each(fn (User $child) => self::refreshFlags($child));
    }

    /**
     * Update the user's Kurozora+ flags from their own entitlements and their parent's.
     *
     * @param User $user
     *
     * @return void
     */
    public static function refreshFlags(User $user): void
    {
        $ownerUUIDs = [$user->uuid];

        if ($user->parent_id !== null) {
            $ownerUUIDs[] = User::whereKey($user->parent_id)->value('uuid');
        }

        $entitlements = UserEntitlement::whereIn('user_id', array_filter($ownerUUIDs))
            ->where('source_type', self::SOURCE_APPLE_RECEIPT)
            ->whereIn('key', ['pro', 'plus'])
            ->get(['user_id', 'key', 'granted_at']);

        $plusEntitlements = $entitlements->where('key', 'plus');

        $user->update([
            'is_pro' => $entitlements->contains('key', 'pro'),
            'is_subscribed' => $plusEntitlements->isNotEmpty(),
            'subscribed_at' => ($plusEntitlements->firstWhere('user_id', $user->uuid) ?? $plusEntitlements->first())?->granted_at,
        ]);

        DB::afterCommit(fn () => app(AchievementService::class)->evaluate($user));
    }
}

