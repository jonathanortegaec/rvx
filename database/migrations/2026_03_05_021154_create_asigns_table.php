<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('assigns', function (Blueprint $table) {
            $table->id();
            $table->string('route');
            $table->integer('sequence')->nullable();
            $table->text('address')->nullable();
            $table->string('unit')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('tracking_no')->nullable();
            $table->string('status')->nullable();
            $table->string('final_status')->nullable();
            $table->timestamp('complete_time')->nullable();
            $table->decimal('weight', 8, 2)->nullable();
            $table->string('weight_type')->nullable();
            $table->string('courier_code')->nullable();
            $table->string('fleet_name')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('customer_account_id')->nullable();
            $table->string('customer_account_code')->nullable();
            $table->timestamp('sync_time')->nullable();
            $table->date('plan_delivery_date')->nullable();
            $table->string('mis_sort_route')->nullable();
            $table->string('mis_sort_driver')->nullable();
            $table->string('mis_sort_driver_fleet')->nullable();
            $table->timestamp('mis_sort_time')->nullable();
            $table->text('geo_location')->nullable();
            $table->string('payment_types')->nullable();
            $table->string('refine_status')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('same_address_deduction_zone')->nullable();
            $table->string('route_name')->nullable();
            $table->date('delivery_assign_date')->nullable();
            $table->text('refine_address')->nullable();
            $table->decimal('dsp_adjust', 10, 2)->nullable();
            $table->decimal('same_address_price_adjust', 10, 2)->nullable();
            $table->decimal('route_price_adjust', 10, 2)->nullable();
            $table->decimal('final_price', 10, 2)->nullable();
            $table->text('note')->nullable();
            $table->decimal('confirm_rate', 10, 2)->nullable();
            $table->foreignId('delivery_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('internal_status')->default('pending'); // pending, completed, cancelled
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assigns');
    }
};
