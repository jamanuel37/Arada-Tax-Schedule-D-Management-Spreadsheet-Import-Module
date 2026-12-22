<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('schedule_ds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('reference', 40);
            $table->string('recipient_tin', 20);
            $table->string('recipient_name', 150);
            $table->date('payment_date');
            // Monetary values are integer minor units, avoiding floating-point arithmetic.
            $table->unsignedBigInteger('gross_minor');
            $table->unsignedBigInteger('withheld_minor');
            $table->char('currency', 3);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['customer_id', 'reference']);
            $table->index(['customer_id', 'payment_date']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('schedule_ds');
    }
};
