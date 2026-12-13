<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\CustomerLoyalty;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoyaltyService
{
    /**
     * Synchronize loyalty and coupon redemption with order status.
     */
    public function syncOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                return;
            }

            $isEligible =
                $lockedOrder->status === 'completed' &&
                $lockedOrder->payment_status === 'verified' &&
                $lockedOrder->customer_id !== null;

            // Credit loyalty when the order is completed and verified.
            if ($isEligible) {
                // Already credited and not reversed.
                if (
                    $lockedOrder->loyalty_processed_at !== null &&
                    $lockedOrder->loyalty_reversed_at === null
                ) {
                    return;
                }

                $customer = Customer::whereKey($lockedOrder->customer_id)
                    ->lockForUpdate()
                    ->first();

                if (! $customer) {
                    return;
                }

                $loyalty = CustomerLoyalty::firstOrCreate(
                    ['customer_id' => $customer->id],
                    [
                        'lifetime_spending' => 0,
                        'lifetime_orders' => 0,
                    ]
                );

                $spending = $this->calculateEligibleSpending($lockedOrder);

                $loyalty->increment('lifetime_spending', $spending);
                $loyalty->increment('lifetime_orders');

                $lockedOrder->forceFill([
                    'loyalty_processed_at' => $lockedOrder->loyalty_processed_at ?? now(),
                    'loyalty_reversed_at' => null,
                ])->saveQuietly();

                $lastOrderAt = Order::where('customer_id', $customer->id)
                    ->whereNotNull('loyalty_processed_at')
                    ->whereNull('loyalty_reversed_at')
                    ->max('created_at');

                $loyalty->update([
                    'last_order_at' => $lastOrderAt,
                ]);

                $loyalty->refresh();

                $this->issueThresholdCoupons($customer, $loyalty);

                return;
            }

            // Reverse loyalty if a previously credited order is no longer eligible.
            if (
                $lockedOrder->loyalty_processed_at !== null &&
                $lockedOrder->loyalty_reversed_at === null
            ) {
                $customer = Customer::whereKey($lockedOrder->customer_id)
                    ->lockForUpdate()
                    ->first();

                if ($customer) {
                    $loyalty = CustomerLoyalty::where('customer_id', $customer->id)
                        ->lockForUpdate()
                        ->first();

                    if ($loyalty) {
                        $spending = $this->calculateEligibleSpending($lockedOrder);

                        $newSpending = max(
                            0,
                            round((float) $loyalty->lifetime_spending - $spending, 2)
                        );

                        $newOrderCount = max(
                            0,
                            (int) $loyalty->lifetime_orders - 1
                        );

                        $lockedOrder->forceFill([
                            'loyalty_reversed_at' => now(),
                        ])->saveQuietly();

                        $lastOrderAt = Order::where('customer_id', $customer->id)
                            ->whereNotNull('loyalty_processed_at')
                            ->whereNull('loyalty_reversed_at')
                            ->max('created_at');

                        $loyalty->update([
                            'lifetime_spending' => $newSpending,
                            'lifetime_orders' => $newOrderCount,
                            'last_order_at' => $lastOrderAt,
                        ]);
                    } else {
                        $lockedOrder->forceFill([
                            'loyalty_reversed_at' => now(),
                        ])->saveQuietly();
                    }
                } else {
                    $lockedOrder->forceFill([
                        'loyalty_reversed_at' => now(),
                    ])->saveQuietly();
                }
            }

            // Release the coupon only when the order is cancelled or rejected/refunded.
            if (
                $lockedOrder->status === 'cancelled' ||
                $lockedOrder->payment_status === 'rejected_refunded'
            ) {
                $this->releaseCoupon($lockedOrder);
            }
        }, 3);
    }

    /**
     * Keep compatibility with any existing calls to this method.
     */
    public function processCompletedOrder(Order $order): void
    {
        $this->syncOrder($order);
    }

    /**
     * Calculate net item spending, excluding delivery fee.
     */
    private function calculateEligibleSpending(Order $order): float
    {
        return max(
            0,
            round(
                (float) $order->subtotal - (float) $order->delivery_fee,
                2
            )
        );
    }

    /**
     * Release a coupon and keep its redemption history.
     */
    private function releaseCoupon(Order $order): void
    {
        $redemption = PromotionRedemption::where('order_id', $order->id)
            ->lockForUpdate()
            ->first();

        if (! $redemption || $redemption->reversed_at !== null) {
            return;
        }

        $redemption->update([
            'reversed_at' => now(),
        ]);

        $coupon = CustomerCoupon::whereKey($redemption->customer_coupon_id)
            ->lockForUpdate()
            ->first();

        if (! $coupon) {
            return;
        }

        // Do not release a coupon if another active redemption uses it.
        $hasOtherActiveRedemption = PromotionRedemption::where(
            'customer_coupon_id',
            $coupon->id
        )
            ->whereNull('reversed_at')
            ->where('id', '!=', $redemption->id)
            ->exists();

        if (! $hasOtherActiveRedemption) {
            $coupon->update([
                'used_at' => null,
            ]);
        }
    }

    /**
     * Issue eligible automatic spending rewards once per promotion.
     */
    private function issueThresholdCoupons(
        Customer $customer,
        CustomerLoyalty $loyalty
    ): void {
        $promotions = Promotion::where('trigger_type', 'threshold')
            ->where('is_active', true)
            ->whereNotNull('target_spending')
            ->where('target_spending', '<=', $loyalty->lifetime_spending)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->get();

        foreach ($promotions as $promotion) {
            $alreadyReceived = CustomerCoupon::where('customer_id', $customer->id)
                ->where('promotion_id', $promotion->id)
                ->exists();

            if ($alreadyReceived) {
                continue;
            }

            do {
                $couponCode = Str::upper(Str::random(10));
            } while (
                CustomerCoupon::where('coupon_code', $couponCode)->exists()
            );

            $expiresAt = now()->addDays($promotion->coupon_validity_days);

            if ($promotion->ends_at && $promotion->ends_at->lt($expiresAt)) {
                $expiresAt = $promotion->ends_at->copy();
            }

            CustomerCoupon::create([
                'customer_id' => $customer->id,
                'promotion_id' => $promotion->id,
                'coupon_code' => $couponCode,
                'discount_type' => $promotion->discount_type,
                'discount_value' => $promotion->discount_value,
                'minimum_order_amount' => $promotion->minimum_order_amount,
                'maximum_discount' => $promotion->maximum_discount,
                'expires_at' => $expiresAt,
            ]);
        }
    }
}
