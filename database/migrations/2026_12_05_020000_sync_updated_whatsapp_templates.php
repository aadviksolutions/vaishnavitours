<?php

use App\Models\WhatsappTemplate;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['new_booking', 'booking_confirmed', 'driver_assigned'] as $key) {
            if (! isset(WhatsappTemplate::EVENTS[$key])) {
                continue;
            }
            $data = WhatsappTemplate::EVENTS[$key];
            WhatsappTemplate::updateOrCreate(
                ['event_key' => $key],
                [
                    'event_label' => $data['label'],
                    'template_body' => $data['default'],
                    'available_variables' => $data['variables'],
                    'is_active' => true,
                    'send_to_customer' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        // Template text updates are non-destructive
    }
};
