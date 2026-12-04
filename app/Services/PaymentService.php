<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private readonly WhatsappService $whatsapp) {}

    /**
     * Record a payment against a booking, update balances independently from booking_status, and generate/update invoice.
     */
    public function recordPayment(Booking $booking, array $data, ?User $recordedBy = null): Payment
    {
        return DB::transaction(function () use ($booking, $data, $recordedBy) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $amount = (float) $data['amount'];

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'gateway' => $data['gateway'] ?? 'Manual / Direct',
                'transaction_id' => $data['transaction_id'] ?? ('TXN-'.strtoupper(uniqid())),
                'amount' => $amount,
                'currency' => 'INR',
                'payment_method' => $data['payment_method'] ?? 'Cash',
                'status' => $data['status'] ?? 'Success',
                'paid_at' => now('Asia/Kolkata'),
                'notes' => $data['notes'] ?? null,
            ]);

            // If payment succeeded, update booking financial totals ONLY (never alter trip completion status)
            if ($payment->status === 'Success') {
                $wasZeroPaid = (float) $booking->paid_amount <= 0;
                $newPaid = round((float) $booking->paid_amount + $amount, 2);

                if ($wasZeroPaid && $newPaid < (float) $booking->total_amount && (float) ($booking->advance_amount ?? 0) <= 0) {
                    $booking->advance_amount = $amount;
                }

                $booking->paid_amount = $newPaid;
                $booking->recalculateFinancials();
                $booking->save();

                app(BookingLifecycleService::class)->recordActivity(
                    $booking,
                    'payment_received',
                    $booking->booking_status,
                    $booking->booking_status,
                    'Payment of ₹'.number_format($amount, 2).' received via '.$payment->payment_method.' (Ref: '.$payment->transaction_id."). Payment Status: {$booking->payment_status}. Balance: ₹".number_format((float) $booking->balance_amount, 2).'.',
                    $recordedBy ? 'admin' : 'gateway',
                    $recordedBy,
                    [
                        'amount' => $amount,
                        'payment_status' => $booking->payment_status,
                        'balance_amount' => (float) $booking->balance_amount,
                    ]
                );

                // Create or update invoice
                $this->syncInvoice($booking);

                // Send payment notification
                Notification::create([
                    'user_id' => $booking->customer_id,
                    'title' => 'Payment Received: ₹'.number_format($amount, 2),
                    'message' => 'We received ₹'.number_format($amount, 2).' for booking #'.$booking->booking_id.'. Remaining balance: ₹'.number_format((float) $booking->balance_amount, 2),
                    'type' => 'payment',
                    'action_url' => '/customer/bookings/'.$booking->id,
                ]);

                Notification::create([
                    'user_id' => null,
                    'title' => 'Payment Received: '.$booking->booking_id,
                    'message' => 'Payment of ₹'.number_format($amount, 2).' received for '.$booking->booking_id." (Balance: ₹".number_format((float) $booking->balance_amount, 2).').',
                    'type' => 'payment',
                    'action_url' => '/admin/bookings/'.$booking->id,
                ]);

                // WhatsApp: payment update
                $this->whatsapp->sendEvent(
                    'payment_update',
                    $this->whatsapp->bookingVariables($booking->fresh()),
                    $booking->customer?->phone ?? null,
                    $booking
                );
            }

            return $payment;
        });
    }

    /**
     * Create or refresh invoice for a booking.
     */
    public function syncInvoice(Booking $booking): Invoice
    {
        $status = 'Unpaid';
        if ($booking->payment_status === Booking::PAY_REFUNDED) {
            $status = 'Refunded';
        } elseif ($booking->paid_amount >= $booking->total_amount && $booking->total_amount > 0) {
            $status = 'Paid';
        } elseif ($booking->paid_amount > 0) {
            $status = 'Partially Paid';
        }

        $totalAmount = (float) $booking->total_amount;
        $taxableAmount = (float) ($booking->taxable_amount > 0 ? $booking->taxable_amount : round($totalAmount / 1.05, 2));
        $gstAmount = (float) ($booking->gst_amount > 0 ? $booking->gst_amount : round($totalAmount - $taxableAmount, 2));
        $cgstAmount = (float) ($booking->cgst_amount > 0 ? $booking->cgst_amount : round($gstAmount / 2, 2));
        $sgstAmount = (float) ($booking->sgst_amount > 0 ? $booking->sgst_amount : round($gstAmount / 2, 2));
        $igstAmount = (float) ($booking->igst_amount ?? 0.00);

        return Invoice::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'customer_id' => $booking->customer_id,
                'total_amount' => $totalAmount,
                'taxable_amount' => $taxableAmount,
                'gst_rate' => 5.00,
                'cgst_amount' => $cgstAmount,
                'sgst_amount' => $sgstAmount,
                'igst_amount' => $igstAmount,
                'gst_amount' => $gstAmount,
                'customer_gstin' => $booking->corporate_gstin,
                'booking_category' => $booking->booking_category ?? Booking::CATEGORY_WEB,
                'paid_amount' => $booking->paid_amount,
                'balance_amount' => $booking->balance_amount,
                'status' => $status,
                'issued_at' => now(),
            ]
        );
    }

    /**
     * Process and record a customer refund for a booking.
     */
    public function recordRefund(Booking $booking, float $amount, string $reason = '', ?User $recordedBy = null): Payment
    {
        return DB::transaction(function () use ($booking, $amount, $reason) {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'gateway' => 'Manual Refund',
                'transaction_id' => 'REF-'.strtoupper(uniqid()),
                'amount' => -abs($amount),
                'currency' => 'INR',
                'payment_method' => 'Refund',
                'status' => 'Refunded',
                'paid_at' => now(),
                'notes' => 'Refund issued: '.$reason,
            ]);

            $newPaid = max(0, (float) $booking->paid_amount - $amount);
            $newBalance = max(0, (float) $booking->total_amount - $newPaid);
            $paymentStatus = $newPaid <= 0 ? Booking::PAY_REFUNDED : Booking::PAY_REFUND_PENDING;

            $booking->update([
                'paid_amount' => $newPaid,
                'balance_amount' => $newBalance,
                'payment_status' => $paymentStatus,
            ]);

            $this->syncInvoice($booking);

            Notification::create([
                'user_id' => $booking->customer_id,
                'title' => 'Refund Processed: ₹'.number_format($amount, 2),
                'message' => 'Refund of ₹'.number_format($amount, 2).' processed for booking #'.$booking->booking_id.'.',
                'type' => 'payment',
                'action_url' => '/customer/bookings/'.$booking->id,
            ]);

            return $payment;
        });
    }

    /**
     * Confirm a verified Razorpay payment and sync booking balances & invoice
     */
    public function confirmRazorpayPayment(Booking $booking, array $paymentDetails): Payment
    {
        return DB::transaction(function () use ($booking, $paymentDetails) {
            $amount = (float) ($paymentDetails['amount'] ?? 0);
            $orderId = $paymentDetails['razorpay_order_id'] ?? null;
            $paymentId = $paymentDetails['razorpay_payment_id'] ?? null;
            $method = $paymentDetails['method'] ?? 'Razorpay Online';

            $existing = Payment::where('razorpay_payment_id', $paymentId)
                ->orWhere('transaction_id', $paymentId)
                ->first();

            if ($existing) {
                return $existing;
            }

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'gateway' => 'Razorpay',
                'transaction_id' => $paymentId ?: ('RZP-'.strtoupper(uniqid())),
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'signature_verified' => 1,
                'amount' => $amount,
                'currency' => 'INR',
                'payment_method' => ucfirst($method),
                'status' => 'Success',
                'paid_at' => now(),
                'captured_at' => now(),
                'notes' => 'Online payment verified via Razorpay Checkout',
            ]);

            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $wasZeroPaid = (float) $booking->paid_amount <= 0;
            $newPaid = round((float) $booking->paid_amount + $amount, 2);

            if ($wasZeroPaid && $newPaid < (float) $booking->total_amount && (float) ($booking->advance_amount ?? 0) <= 0) {
                $booking->advance_amount = $amount;
            }

            $booking->paid_amount = $newPaid;
            $booking->razorpay_order_id = $orderId;
            if ($booking->booking_status === 'Pending') {
                $booking->booking_status = Booking::STATUS_UPCOMING;
                $booking->confirmed_at = $booking->confirmed_at ?? now('Asia/Kolkata');
            }
            $booking->recalculateFinancials();
            $booking->save();

            app(BookingLifecycleService::class)->recordActivity(
                $booking,
                'payment_received',
                $booking->booking_status,
                $booking->booking_status,
                'Online Razorpay payment of ₹'.number_format($amount, 2)." confirmed (ID: {$paymentId}). Payment Status: {$booking->payment_status}.",
                'gateway',
                null,
                [
                    'amount' => $amount,
                    'payment_status' => $booking->payment_status,
                    'balance_amount' => (float) $booking->balance_amount,
                ]
            );

            $this->syncInvoice($booking);

            if ($booking->customer_id) {
                Notification::create([
                    'user_id' => $booking->customer_id,
                    'title' => 'Payment Confirmed: ₹'.number_format($amount, 2),
                    'message' => 'Online payment confirmed for booking #'.$booking->booking_id.'. Remaining balance: ₹'.number_format($newBalance, 2),
                    'type' => 'payment',
                    'action_url' => '/customer/bookings/'.$booking->id,
                ]);
            }

            return $payment;
        });
    }
}
