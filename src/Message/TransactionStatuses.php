<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

/**
 * Transaction and refund statuses of the MakeCommerce API.
 *
 * @link https://developer.makecommerce.net/guides/custom-api/RegularPaymentFlow
 */
final class TransactionStatuses
{
    /** Transaction was initiated by the shop. */
    public const CREATED = 'CREATED';

    /** Payment process is in progress. */
    public const PENDING = 'PENDING';

    /** Payment process is in progress (some payment methods only, does not guarantee completion). */
    public const APPROVED = 'APPROVED';

    /** Transaction has been successfully paid. */
    public const COMPLETED = 'COMPLETED';

    /** Payment was cancelled or declined. */
    public const CANCELLED = 'CANCELLED';

    /** Customer has not completed the payment in time. */
    public const EXPIRED = 'EXPIRED';

    /** Transaction amount has been partially refunded. */
    public const PART_REFUNDED = 'PART_REFUNDED';

    /** Transaction amount has been fully refunded. */
    public const REFUNDED = 'REFUNDED';

    /** Refund was initiated. */
    public const REFUND_CREATED = 'CREATED';

    /** Refund is being processed. */
    public const REFUND_PENDING = 'PENDING';

    /** Refund has been paid out to the customer. */
    public const REFUND_SETTLED = 'SETTLED';

    /** Refund was cancelled. */
    public const REFUND_CANCELLED = 'CANCELLED';

    /** Refund failed. */
    public const REFUND_FAILED = 'FAILED';

    /**
     * Whether the given transaction status represents a successfully paid transaction.
     */
    public static function isSuccessful(string $status): bool
    {
        return $status === self::COMPLETED;
    }

    /**
     * Whether the given transaction status represents a payment still in progress.
     */
    public static function isPending(string $status): bool
    {
        return in_array($status, [self::CREATED, self::PENDING, self::APPROVED], true);
    }

    /**
     * Whether the given transaction status represents a cancelled or expired payment.
     */
    public static function isCancelled(string $status): bool
    {
        return in_array($status, [self::CANCELLED, self::EXPIRED], true);
    }

    /**
     * Whether the given transaction status represents a refunded payment.
     */
    public static function isRefunded(string $status): bool
    {
        return in_array($status, [self::PART_REFUNDED, self::REFUNDED], true);
    }

    /**
     * Whether the given refund status represents an accepted or settled refund.
     */
    public static function refundIsSuccessful(string $status): bool
    {
        return in_array($status, [self::REFUND_CREATED, self::REFUND_PENDING, self::REFUND_SETTLED], true);
    }

    /**
     * Whether the given refund status represents a refund still being processed.
     */
    public static function refundIsPending(string $status): bool
    {
        return in_array($status, [self::REFUND_CREATED, self::REFUND_PENDING], true);
    }

    /**
     * Whether the given refund status represents a cancelled refund.
     */
    public static function refundIsCancelled(string $status): bool
    {
        return $status === self::REFUND_CANCELLED;
    }
}
