<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Driver;
use App\Models\Notification;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BookingLifecycleService
{
    public function __construct(private readonly WhatsappService $whatsapp) {}

    /**
     * Parse booking's scheduled pickup date & time cleanly in Asia/Kolkata (IST).
     */
    public function scheduledPickupAtIst(Booking $booking): ?Carbon
    {
        return $booking->scheduled_pickup_at_ist;
    }

    /**
     * Process all confirmed Upcoming bookings whose scheduled IST pickup time has been reached.
     * Race-condition safe across concurrent cron runs or dashboard page loads.
     */
    public function processDueBookings(?Carbon $nowIst = null): int
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('bookings', 'running_at')) {
                return 0;
            }
        } catch (\Throwable) {
            return 0;
        }

        $nowIst = $nowIst ? $nowIst->copy()->setTimezone('Asia/Kolkata') : Carbon::now('Asia/Kolkata');

        $lock = Cache::lock('vaishnavi:booking_lifecycle_sync', 25);
        $acquired = false;

        try {
            $acquired = $lock->get();
        } catch (\Throwable) {
            // Fall back to DB row locks cleanly if cache driver does not support atomic locks
            $acquired = true;
        }

        if (! $acquired) {
            return 0;
        }

        try {
            $candidateIds = Booking::query()
                ->whereIn('booking_status', [Booking::STATUS_UPCOMING, 'Confirmed', 'Vehicle Assigned', 'Driver Assigned'])
                ->whereNull('cancelled_at')
                ->whereNull('dropped_at')
                ->whereNull('running_at')
                ->whereDate('travel_date', '<=', $nowIst->toDateString())
                ->orderBy('travel_date')
                ->orderBy('travel_time')
                ->pluck('id');

            $transitioned = 0;

            foreach ($candidateIds as $bookingId) {
                $moved = DB::transaction(function () use ($bookingId, $nowIst): bool {
                    $booking = Booking::where('id', $bookingId)->lockForUpdate()->first();
                    if (! $booking) {
                        return false;
                    }

                    // Strict guard: never re-transition or touch Cancelled / Completed / Running bookings
                    if (! $booking->isUpcoming() || $booking->isCancelled() || $booking->isCompleted() || $booking->running_at !== null || $booking->dropped_at !== null) {
                        return false;
                    }

                    $pickupIst = $this->scheduledPickupAtIst($booking);
                    if (! $pickupIst || $pickupIst->gt($nowIst)) {
                        return false;
                    }

                    $this->applyRunningTransition(
                        $booking,
                        'system',
                        null,
                        'Pickup schedule reached ('.$pickupIst->format('d M Y, h:i A').' IST). Automatically transitioned from Upcoming to Running.'
                    );

                    return true;
                });

                if ($moved) {
                    $transitioned++;
                }
            }

            return $transitioned;
        } finally {
            try {
                $lock->release();
            } catch (\Throwable) {
                // Ignore lock release failure if already expired or fallback mode used
            }
        }
    }

    /**
     * Transition a booking to Running status (either automatically at pickup time or manually by admin).
     */
    public function transitionToRunning(Booking $booking, string $source = 'admin', ?User $actor = null, ?string $remarks = null): Booking
    {
        return DB::transaction(function () use ($booking, $source, $actor, $remarks) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages([
                    'booking_status' => ['Cancelled bookings cannot move to Running.'],
                ]);
            }

            if ($locked->isCompleted()) {
                throw ValidationException::withMessages([
                    'booking_status' => ['Completed bookings cannot revert to Running.'],
                ]);
            }

            if ($locked->booking_status === Booking::STATUS_RUNNING) {
                return $locked;
            }

            return $this->applyRunningTransition($locked, $source, $actor, $remarks);
        });
    }

    /**
     * Mark customer as successfully dropped & complete the booking with independent payment verification.
     */
    public function markAsDropped(Booking $booking, ?User $admin = null, ?string $remarks = null, ?Carbon $droppedAt = null): Booking
    {
        return DB::transaction(function () use ($booking, $admin, $remarks, $droppedAt) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages([
                    'booking_status' => ['A cancelled booking cannot be marked as dropped.'],
                ]);
            }

            if ($locked->isCompleted() && $locked->dropped_at !== null) {
                return $locked;
            }

            $oldStatus = $locked->booking_status;
            $dropTime = ($droppedAt ?: Carbon::now('Asia/Kolkata'))->copy()->setTimezone('Asia/Kolkata');
            $nowIst = Carbon::now('Asia/Kolkata');

            $locked->booking_status = Booking::STATUS_COMPLETED;
            $locked->dropped_at = $dropTime;
            $locked->completed_at = $nowIst;
            $locked->completed_by = $admin?->id;
            $locked->recalculateFinancials();
            $locked->save();

            // Release assigned vehicle & driver if not engaged in another Upcoming/Running booking
            $this->releaseFleetResourcesIfFree($locked);

            // Sync Trip record
            if ($locked->trip) {
                $isSettled = (float) $locked->balance_amount <= 0;
                $locked->trip->update([
                    'status' => Booking::STATUS_COMPLETED,
                    'journey_status' => 'Journey Completed',
                    'completed_at' => $dropTime,
                    'trip_status' => $isSettled ? 'Closed' : 'Open',
                    'closed_at' => $isSettled ? $nowIst : null,
                    'closed_by' => $isSettled ? $admin?->id : null,
                    'closure_reason' => $isSettled ? 'Customer dropped and full payment confirmed.' : 'Customer dropped; pending balance recovery.',
                ]);
            }

            $actorName = $admin?->name ?? 'Administrator';
            $dropNote = $remarks ?: "Customer marked as successfully dropped at {$dropTime->format('d M Y, h:i A')} IST by {$actorName}.";

            $this->recordActivity(
                $locked,
                'customer_dropped',
                $oldStatus,
                Booking::STATUS_COMPLETED,
                $dropNote,
                'admin',
                $admin,
                ['dropped_at' => $dropTime->toIso8601String()]
            );

            $payStatusSummary = $locked->payment_status;
            $balanceFormatted = number_format((float) $locked->balance_amount, 2);
            $completionNote = "Booking marked Completed after drop confirmation. Payment Status: {$payStatusSummary}".((float) $locked->balance_amount > 0 ? " (Pending Balance: ₹{$balanceFormatted})." : ' (Full amount received).');

            $this->recordActivity(
                $locked,
                'booking_completed',
                $oldStatus,
                Booking::STATUS_COMPLETED,
                $completionNote,
                'admin',
                $admin,
                [
                    'payment_status' => $payStatusSummary,
                    'total_amount' => (float) $locked->total_amount,
                    'paid_amount' => (float) $locked->paid_amount,
                    'balance_amount' => (float) $locked->balance_amount,
                ]
            );

            $this->dispatchLifecycleNotifications($locked, Booking::STATUS_COMPLETED, $dropNote);

            return $locked->fresh();
        });
    }

    /**
     * When pickup date or time is edited on an active booking, recalculate Running/Upcoming eligibility in IST.
     */
    public function recalculateScheduleEligibility(Booking $booking, ?User $admin = null): Booking
    {
        if ($booking->isCancelled() || $booking->isCompleted() || $booking->dropped_at !== null) {
            return $booking;
        }

        $nowIst = Carbon::now('Asia/Kolkata');
        $pickupIst = $this->scheduledPickupAtIst($booking);

        if (! $pickupIst) {
            return $booking;
        }

        if ($booking->isUpcoming() && $pickupIst->lte($nowIst)) {
            return $this->transitionToRunning(
                $booking,
                'system',
                $admin,
                'Pickup schedule updated to '.$pickupIst->format('d M Y, h:i A').' IST (reached); automatically transitioned to Running.'
            );
        }

        if ($booking->isRunning() && $pickupIst->gt($nowIst)) {
            return DB::transaction(function () use ($booking, $pickupIst, $admin) {
                $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
                if ($locked->isCompleted() || $locked->isCancelled() || $locked->dropped_at !== null) {
                    return $locked;
                }

                $oldStatus = $locked->booking_status;
                $locked->update([
                    'booking_status' => Booking::STATUS_UPCOMING,
                    'running_at' => null,
                ]);

                if ($locked->trip) {
                    $locked->trip->update([
                        'status' => Booking::STATUS_UPCOMING,
                        'journey_status' => 'Scheduled',
                    ]);
                }

                $this->recordActivity(
                    $locked,
                    'schedule_updated',
                    $oldStatus,
                    Booking::STATUS_UPCOMING,
                    'Pickup time rescheduled to future (' . $pickupIst->format('d M Y, h:i A') . ' IST). Status recalculated to Upcoming.',
                    $admin ? 'admin' : 'system',
                    $admin
                );

                return $locked;
            });
        }

        return $booking;
    }

    /**
     * Record a deduplicated activity entry in booking_status_histories.
     */
    public function recordActivity(
        Booking $booking,
        string $eventType,
        ?string $oldStatus,
        string $newStatus,
        string $remarks,
        string $source = 'admin',
        ?User $actor = null,
        array $metadata = []
    ): BookingStatusHistory {
        // Deduplicate strict automated running/drop events so duplicate cron executions never log twice
        if (in_array($eventType, ['moved_to_running', 'customer_dropped', 'booking_completed'], true)) {
            $existing = BookingStatusHistory::where('booking_id', $booking->id)
                ->where('event_type', $eventType)
                ->where('new_status', $newStatus)
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'event_type' => $eventType,
            'changed_by' => $actor?->id,
            'source' => $source,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'remarks' => $remarks,
            'metadata' => ! empty($metadata) ? $metadata : null,
            'comment' => $remarks,
            'created_at' => Carbon::now('Asia/Kolkata'),
        ]);
    }

    protected function applyRunningTransition(Booking $booking, string $source, ?User $actor, ?string $remarks): Booking
    {
        $oldStatus = $booking->booking_status;
        $nowIst = Carbon::now('Asia/Kolkata');

        $booking->booking_status = Booking::STATUS_RUNNING;
        $booking->running_at = $booking->running_at ?? $nowIst;
        $booking->confirmed_at = $booking->confirmed_at ?? $nowIst;
        $booking->save();

        // Mark assigned fleet & driver as On Trip
        if ($booking->vehicle && ! in_array($booking->vehicle->status, ['Maintenance', 'Inactive'], true)) {
            $booking->vehicle->update(['status' => 'On Trip']);
        }
        if ($booking->driver && $booking->driver->status !== 'Inactive') {
            $booking->driver->update(['status' => 'On Trip']);
        }

        // Sync Trip record
        if ($booking->trip) {
            $booking->trip->update([
                'status' => Booking::STATUS_RUNNING,
                'journey_status' => 'Ongoing',
                'started_at' => $booking->trip->started_at ?? $nowIst,
            ]);
        }

        $pickupIst = $this->scheduledPickupAtIst($booking);
        $note = $remarks ?: (
            $source === 'system'
                ? 'Automatically moved from Upcoming to Running at scheduled pickup time ('.($pickupIst?->format('d M Y, h:i A') ?? $nowIst->format('d M Y, h:i A')).' IST).'
                : 'Booking moved to Running by '.($actor?->name ?? 'Administrator').'.'
        );

        $this->recordActivity(
            $booking,
            'moved_to_running',
            $oldStatus,
            Booking::STATUS_RUNNING,
            $note,
            $source,
            $actor,
            ['running_at' => $nowIst->toIso8601String()]
        );

        $this->dispatchLifecycleNotifications($booking, Booking::STATUS_RUNNING, $note);

        return $booking->fresh();
    }

    protected function releaseFleetResourcesIfFree(Booking $booking): void
    {
        $vehicleIds = array_filter(array_unique([$booking->vehicle_id, $booking->trip?->vehicle_id]));
        foreach ($vehicleIds as $vId) {
            $veh = Vehicle::find($vId);
            if ($veh && ! in_array($veh->status, ['Maintenance', 'Inactive'], true)) {
                $hasOther = Booking::where('vehicle_id', $veh->id)
                    ->where('id', '!=', $booking->id)
                    ->whereNotIn('booking_status', [Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED])
                    ->exists();
                if (! $hasOther) {
                    $veh->update(['status' => 'Available']);
                }
            }
        }

        $driverIds = array_filter(array_unique([$booking->driver_id, $booking->trip?->driver_id]));
        foreach ($driverIds as $dId) {
            $drv = Driver::find($dId);
            if ($drv && $drv->status !== 'Inactive') {
                $hasOther = Booking::where('driver_id', $drv->id)
                    ->where('id', '!=', $booking->id)
                    ->whereNotIn('booking_status', [Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED])
                    ->exists();
                if (! $hasOther) {
                    $drv->update(['status' => 'Available']);
                }
            }
        }
    }

    protected function dispatchLifecycleNotifications(Booking $booking, string $newStatus, string $remarks): void
    {
        try {
            $customerTitle = "Booking #{$booking->booking_id} {$newStatus}";
            $customerMessage = match ($newStatus) {
                Booking::STATUS_RUNNING => "Your trip #{$booking->booking_id} is now Running. Have a safe journey!",
                Booking::STATUS_COMPLETED => "Your trip #{$booking->booking_id} has been completed. Thank you for travelling with Vaishnavi Tours!",
                default => "Your booking #{$booking->booking_id} status is now {$newStatus}.",
            };

            if ($booking->customer_id) {
                Notification::firstOrCreate([
                    'user_id' => $booking->customer_id,
                    'title' => $customerTitle,
                    'type' => 'trip',
                ], [
                    'message' => $customerMessage,
                    'action_url' => '/customer/bookings/'.$booking->id,
                ]);
            }

            Notification::firstOrCreate([
                'user_id' => null,
                'title' => "Booking #{$booking->booking_id} {$newStatus}",
                'type' => 'booking',
            ], [
                'message' => "Booking #{$booking->booking_id} moved to '{$newStatus}'. {$remarks}",
                'action_url' => '/admin/bookings/'.$booking->id,
            ]);

            $waEvent = match ($newStatus) {
                Booking::STATUS_RUNNING => 'trip_started',
                Booking::STATUS_COMPLETED => 'trip_completed',
                default => null,
            };

            if ($waEvent) {
                $this->whatsapp->sendEvent(
                    $waEvent,
                    $this->whatsapp->bookingVariables($booking->fresh()),
                    $this->whatsapp->getCustomerPhone($booking),
                    $booking
                );
            }
        } catch (\Throwable $e) {
            Log::warning("Lifecycle notification dispatch warning for Booking #{$booking->booking_id}: ".$e->getMessage());
        }
    }
}
