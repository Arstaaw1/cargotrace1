<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. CARRIERS
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('contact_email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->string('country', 100)->default('Global');
            $table->enum('service_type', ['sea', 'air', 'land', 'multimodal'])->default('multimodal');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. LOCATIONS
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->nullable()->unique();
            $table->string('city', 100);
            $table->string('state', 100)->nullable();
            $table->string('country', 100);
            $table->string('country_code', 5)->nullable();
            $table->enum('type', ['port', 'airport', 'warehouse', 'distribution_center', 'transit_hub', 'other'])->default('warehouse');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('timezone', 50)->default('UTC');
            $table->timestamps();
        });

        // 3. SHIPMENTS
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 50)->unique();
            $table->string('reference_number', 50)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Customer owner
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->foreignId('origin_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->cascadeOnDelete();
            
            // Sender & Receiver details
            $table->string('sender_name');
            $table->string('sender_phone', 30)->nullable();
            $table->string('sender_address')->nullable();
            $table->string('receiver_name');
            $table->string('receiver_phone', 30)->nullable();
            $table->string('receiver_address')->nullable();

            // Cargo properties
            $table->enum('transport_mode', ['sea', 'air', 'land', 'multimodal'])->default('sea');
            $table->string('cargo_type', 100)->default('General Cargo');
            $table->text('cargo_description')->nullable();
            $table->decimal('weight_kg', 10, 2)->default(0);
            $table->decimal('volume_cbm', 10, 2)->default(0);
            $table->integer('quantity')->default(1);

            // Lifecycle status
            $table->enum('status', [
                'pending',
                'confirmed',
                'picked_up',
                'in_transit',
                'at_port',
                'out_for_delivery',
                'delivered',
                'delayed',
                'cancelled'
            ])->default('pending')->index();

            // Timing & ETA
            $table->dateTime('shipping_date')->nullable();
            $table->dateTime('estimated_delivery')->nullable();
            $table->dateTime('actual_delivery')->nullable();

            // Delay detection
            $table->boolean('is_delayed')->default(false);
            $table->integer('delay_hours')->default(0);
            $table->enum('delay_severity', ['none', 'low', 'medium', 'high'])->default('none');
            $table->string('delay_reason')->nullable();

            // Last known coordinates (for quick map queries)
            $table->decimal('current_lat', 10, 7)->nullable();
            $table->decimal('current_lng', 10, 7)->nullable();
            $table->string('current_location_name')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. SHIPMENT ITEMS (Detail Barang)
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->string('item_name');
            $table->string('hs_code', 30)->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('weight_kg', 10, 2)->default(0);
            $table->decimal('declared_value', 12, 2)->default(0);
            $table->string('currency', 5)->default('USD');
            $table->timestamps();
        });

        // 5. TRACKING EVENTS (Riwayat Perjalanan / Timeline)
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 50); // e.g. picked_up, in_transit, at_port, out_for_delivery, delivered
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location_name');
            $table->string('country', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('event_time');
            $table->timestamps();
        });

        // 6. SHIPMENT EXCEPTIONS (Masalah / Gangguan)
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', [
                'delayed',
                'customs_hold',
                'weather_delay',
                'port_congestion',
                'documentation_issue',
                'damaged',
                'misrouted',
                'address_issue',
                'other'
            ]);
            $table->enum('severity', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['open', 'investigating', 'resolved', 'closed'])->default('open');
            $table->text('description');
            $table->text('resolution_notes')->nullable();
            $table->dateTime('reported_at');
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        // 7. NOTIFICATIONS (In-app notifications)
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->string('title');
            $table->text('message');
            $table->enum('type', ['info', 'warning', 'success', 'danger'])->default('info');
            $table->boolean('is_read')->default(false);
            $table->string('action_url')->nullable();
            $table->timestamps();
        });

        // 8. AUDIT LOGS
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action'); // created, updated, deleted, status_changed, etc.
            $table->string('module', 50); // shipment, tracking, user, exception, carrier
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('shipment_exceptions');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('carriers');
    }
};
