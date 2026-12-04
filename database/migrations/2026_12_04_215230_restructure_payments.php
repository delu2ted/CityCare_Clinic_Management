<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount_paid', 10, 2)->default(0)->after('amount');
            $table->timestamp('paid_at')->nullable()->after('status');
            $table->foreignId('recorded_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('recorded_by');
            $table->string('void_reason')->nullable()->after('voided_at');
            $table->unique('appointment_id');   // one payment record per appointment
        });

        // Existing fully-paid rows: treat the whole amount as received
        DB::table('payments')->where('status', 'paid')->update([
            'amount_paid' => DB::raw('amount'),
            'paid_at'     => DB::raw('updated_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['appointment_id']);
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn(['amount_paid', 'paid_at', 'voided_at', 'void_reason']);
        });
    }
};