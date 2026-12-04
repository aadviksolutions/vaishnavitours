<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('booking_status');
            }
            if (! Schema::hasColumn('bookings', 'running_at')) {
                $table->timestamp('running_at')->nullable()->after('confirmed_at');
            }
            if (! Schema::hasColumn('bookings', 'dropped_at')) {
                $table->timestamp('dropped_at')->nullable()->after('running_at');
            }
            if (! Schema::hasColumn('bookings', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('dropped_at');
            }
            if (! Schema::hasColumn('bookings', 'completed_by')) {
                $table->foreignId('completed_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('bookings', 'advance_amount')) {
                $table->decimal('advance_amount', 10, 2)->default(0.00)->after('total_amount');
            }
        });

        Schema::table('booking_status_histories', function (Blueprint $table) {
            if (! Schema::hasColumn('booking_status_histories', 'event_type')) {
                $table->string('event_type', 60)->nullable()->after('booking_id')->index();
            }
            if (! Schema::hasColumn('booking_status_histories', 'source')) {
                $table->string('source', 30)->default('admin')->after('changed_by');
            }
            if (! Schema::hasColumn('booking_status_histories', 'metadata')) {
                $table->json('metadata')->nullable()->after('remarks');
            }
        });

        // Safely migrate existing bookings without losing any booking records or payment history
        DB::transaction(function () {
            // 1. Backfill advance_amount from existing paid_amount where applicable
            DB::table('bookings')
                ->where('paid_amount', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('advance_amount')->orWhere('advance_amount', '<=', 0);
                })
                ->update(['advance_amount' => DB::raw('paid_amount')]);

            // 2. Migrate legacy booking_status values to canonical 4-status lifecycle
            DB::table('bookings')
                ->whereIn('booking_status', ['Pending', 'Confirmed', 'Vehicle Assigned', 'Driver Assigned'])
                ->update([
                    'booking_status' => 'Upcoming',
                    'confirmed_at' => DB::raw('COALESCE(confirmed_at, created_at)'),
                ]);

            DB::table('bookings')
                ->whereIn('booking_status', ['Trip Started', 'On The Way', 'Started', 'On Trip'])
                ->update([
                    'booking_status' => 'Running',
                    'confirmed_at' => DB::raw('COALESCE(confirmed_at, created_at)'),
                    'running_at' => DB::raw('COALESCE(running_at, updated_at)'),
                ]);

            DB::table('bookings')
                ->where('booking_status', 'Completed')
                ->update([
                    'confirmed_at' => DB::raw('COALESCE(confirmed_at, created_at)'),
                    'dropped_at' => DB::raw('COALESCE(dropped_at, updated_at)'),
                    'completed_at' => DB::raw('COALESCE(completed_at, updated_at)'),
                ]);

            // 3. Migrate legacy payment_status values cleanly while keeping financials exact
            DB::table('bookings')
                ->where('payment_status', 'Paid')
                ->update(['payment_status' => 'Fully Paid']);

            DB::table('bookings')
                ->where('payment_status', 'Partial')
                ->update(['payment_status' => 'Partially Paid']);

            DB::table('bookings')
                ->where('payment_status', 'Pending')
                ->update(['payment_status' => 'Unpaid']);

            // 4. Sync existing Trip statuses cleanly
            if (Schema::hasTable('trips')) {
                DB::table('trips')
                    ->whereIn('status', ['Driver Assigned', 'Scheduled'])
                    ->update(['status' => 'Upcoming']);

                DB::table('trips')
                    ->whereIn('status', ['Trip Started', 'On The Way', 'Started'])
                    ->update(['status' => 'Running']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking_status_histories', function (Blueprint $table) {
            foreach (['metadata', 'source', 'event_type'] as $col) {
                if (Schema::hasColumn('booking_status_histories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'completed_by')) {
                $table->dropForeign(['completed_by']);
                $table->dropColumn('completed_by');
            }
            foreach (['advance_amount', 'completed_at', 'dropped_at', 'running_at', 'confirmed_at'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
