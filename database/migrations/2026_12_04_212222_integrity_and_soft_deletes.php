<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->after('role');
            $table->softDeletes();
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->softDeletes();
            $table->unique('user_id');
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->softDeletes();
            $table->unique('user_id');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->softDeletes();
        });

        // Cascade -> restrict. Skipped on SQLite (the test database) to keep tests reliable;
        // the real MySQL database gets the change.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            });
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            });
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropForeign(['patient_id']);
                $table->dropForeign(['doctor_id']);
                $table->foreign('patient_id')->references('id')->on('patients')->restrictOnDelete();
                $table->foreign('doctor_id')->references('id')->on('doctors')->restrictOnDelete();
            });
            Schema::table('payments', function (Blueprint $table) {
                $table->dropForeign(['appointment_id']);
                $table->dropForeign(['patient_id']);
                $table->foreign('appointment_id')->references('id')->on('appointments')->restrictOnDelete();
                $table->foreign('patient_id')->references('id')->on('patients')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropForeign(['appointment_id']);
                $table->dropForeign(['patient_id']);
                $table->foreign('appointment_id')->references('id')->on('appointments')->cascadeOnDelete();
                $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
            });
            Schema::table('appointments', function (Blueprint $table) {
                $table->dropForeign(['patient_id']);
                $table->dropForeign(['doctor_id']);
                $table->foreign('patient_id')->references('id')->on('patients')->cascadeOnDelete();
                $table->foreign('doctor_id')->references('id')->on('doctors')->cascadeOnDelete();
            });
            Schema::table('doctors', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
            Schema::table('patients', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        Schema::table('appointments', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropSoftDeletes();
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropSoftDeletes();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('deactivated_at');
            $table->dropSoftDeletes();
        });
    }
};