<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use App\Models\Customer;
use App\Models\CustomerCoupon;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PromotionController extends Controller
{
    /**
     * Display all promotions.
     */
    public function index(): View
    {
        $promotions = Promotion::withCount('coupons')
            ->latest()
            ->paginate(15);

        return view('admin.promotions.index', compact('promotions'));
    }

    /**
     * Show create form.
     */
    public function create(): View
    {
        $promotion = new Promotion();

        return view('admin.promotions.form', [
            'promotion' => $promotion,
            'pageTitle' => 'Create Promotion',
            'formAction' => route('admin.promotions.store'),
            'formMethod' => 'POST',
        ]);
    }

    /**
     * Store a new promotion.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePromotion($request);

        $data['is_active'] = $request->boolean('is_active');

        Promotion::create($data);

        return redirect()
            ->route('admin.promotions')
            ->with('success', 'Promotion created successfully.');
    }

    /**
     * Show edit form.
     */
    public function edit(int $id): View
    {
        $promotion = Promotion::findOrFail($id);

        return view('admin.promotions.form', [
            'promotion' => $promotion,
            'pageTitle' => 'Edit Promotion',
            'formAction' => route('admin.promotions.update', $promotion->id),
            'formMethod' => 'PUT',
        ]);
    }

    /**
     * Update a promotion.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $promotion = Promotion::findOrFail($id);

        $data = $this->validatePromotion($request);
        $data['is_active'] = $request->boolean('is_active');

        $promotion->update($data);

        return redirect()
            ->route('admin.promotions')
            ->with('success', 'Promotion updated successfully.');
    }

    /**
     * Activate or deactivate a promotion.
     */
    public function toggleStatus(int $id): RedirectResponse
    {
        $promotion = Promotion::findOrFail($id);

        $promotion->update([
            'is_active' => ! $promotion->is_active,
        ]);

        $message = $promotion->is_active
            ? 'Promotion activated successfully.'
            : 'Promotion deactivated successfully.';

        return redirect()
            ->route('admin.promotions')
            ->with('success', $message);
    }


    /**
     * Show manual coupon issuing form.
     */
    public function issueForm(int $id): View
    {
        $promotion = Promotion::where('trigger_type', 'manual')
            ->findOrFail($id);

        return view('admin.promotions.issue', compact('promotion'));
    }

    /**
     * Issue a manual coupon to an existing customer.
     */
    public function issueCoupon(Request $request, int $id): RedirectResponse
    {
        $promotion = Promotion::where('trigger_type', 'manual')
            ->findOrFail($id);

        // Promotion must be active and within its schedule.
        abort_unless($promotion->is_active, 422, 'This promotion is inactive.');

        abort_if(
            $promotion->starts_at && $promotion->starts_at->isFuture(),
            422,
            'This promotion has not started yet.'
        );

        abort_if(
            $promotion->ends_at && $promotion->ends_at->isPast(),
            422,
            'This promotion has already ended.'
        );

        $data = $request->validate([
            'customer_phone' => ['required', 'string', 'max:40'],
        ]);

        $customer = Customer::where(
            'phone',
            trim($data['customer_phone'])
        )->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_phone' => 'No customer found with this phone number.',
            ]);
        }

        // One customer can receive this promotion only once.
        $alreadyIssued = CustomerCoupon::where('customer_id', $customer->id)
            ->where('promotion_id', $promotion->id)
            ->exists();

        if ($alreadyIssued) {
            throw ValidationException::withMessages([
                'customer_phone' => 'This customer has already received this promotion.',
            ]);
        }

        // Generate a unique coupon code.
        do {
            $couponCode = 'MAN-' . Str::upper(Str::random(10));
        } while (
            CustomerCoupon::where('coupon_code', $couponCode)->exists()
        );

        $expiresAt = now()->addDays($promotion->coupon_validity_days);

        // Do not let the coupon outlive its promotion.
        if ($promotion->ends_at && $promotion->ends_at->lt($expiresAt)) {
            $expiresAt = $promotion->ends_at->copy();
        }

        $coupon = CustomerCoupon::create([
            'customer_id' => $customer->id,
            'promotion_id' => $promotion->id,
            'coupon_code' => $couponCode,
            'discount_type' => $promotion->discount_type,
            'discount_value' => $promotion->discount_value,
            'minimum_order_amount' => $promotion->minimum_order_amount,
            'maximum_discount' => $promotion->maximum_discount,
            'expires_at' => $expiresAt,
        ]);

        return redirect()
            ->route('admin.promotions')
            ->with(
                'success',
                "Coupon {$coupon->coupon_code} issued to {$customer->name} successfully."
            );
    }


    /**
     * Validate promotion data.
     */
    private function validatePromotion(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],

            'trigger_type' => ['required', 'in:threshold,manual'],

            'target_spending' => [
                'nullable',
                'required_if:trigger_type,threshold',
                'numeric',
                'min:0.01',
            ],

            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],

            'minimum_order_amount' => ['required', 'numeric', 'min:0'],
            'maximum_discount' => ['nullable', 'numeric', 'min:0.01'],

            'coupon_validity_days' => [
                'required',
                'integer',
                'min:1',
                'max:3650',
            ],

            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],

            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (
            $data['discount_type'] === 'percentage' &&
            (float) $data['discount_value'] > 100
        ) {
            throw ValidationException::withMessages([
                'discount_value' => 'Percentage discount cannot exceed 100%.',
            ]);
        }

        if (
            ! empty($data['starts_at']) &&
            ! empty($data['ends_at']) &&
            strtotime($data['ends_at']) < strtotime($data['starts_at'])
        ) {
            throw ValidationException::withMessages([
                'ends_at' => 'End date must be after or equal to start date.',
            ]);
        }

        // Manual promotions do not need a spending threshold.
        if ($data['trigger_type'] === 'manual') {
            $data['target_spending'] = null;
        }

        return $data;
    }
}
