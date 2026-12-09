<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truecargo_shipments', function (Blueprint $table) {
            $table->id();
            // ShipmentResponse referans numarası taşımaz; persist() bunu yalnızca
            // çağıran açıkça verirse yazabilir. Bu yüzden boş bırakılabilir.
            $table->string('reference_number')->nullable()->index();
            $table->string('tracking_number')->nullable()->index();
            $table->string('carrier', 50)->index();
            $table->string('carrier_reference_id')->nullable()->index();
            $table->string('barcode')->nullable();
            $table->string('status', 30)->index();
            $table->string('service_type', 30)->nullable();
            $table->string('payment_type', 30)->nullable();
            $table->decimal('total_weight', 8, 3)->default(0);
            $table->decimal('total_desi', 8, 2)->default(0);
            $table->unsignedSmallInteger('package_count')->default(1);
            $table->unsignedBigInteger('cod_amount')->nullable();
            $table->unsignedBigInteger('shipping_cost')->nullable();
            $table->string('currency', 5)->default('949');
            $table->string('error_code', 50)->nullable();
            $table->text('error_message')->nullable();
            $table->string('label_url')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truecargo_shipments');
    }
};
