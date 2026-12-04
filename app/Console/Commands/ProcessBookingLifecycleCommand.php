<?php

namespace App\Console\Commands;

use App\Services\BookingLifecycleService;
use Illuminate\Console\Command;

class ProcessBookingLifecycleCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bookings:process-lifecycle';

    /**
     * The console command description.
     */
    protected $description = 'Automatically transition eligible confirmed Upcoming bookings to Running when scheduled IST pickup time is reached';

    /**
     * Execute the console command.
     */
    public function handle(BookingLifecycleService $lifecycleService): int
    {
        $count = $lifecycleService->processDueBookings();

        $this->info('['.now('Asia/Kolkata')->format('Y-m-d H:i:s')." IST] Processed due bookings. Transitioned to Running: {$count}");

        return self::SUCCESS;
    }
}
