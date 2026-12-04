public function up(): void
{
    Schema::table('departments', function (Blueprint $table) {
        $table->decimal('consultation_fee', 10, 2)->default(50000)->after('description');
    });

    // Add the replacement index FIRST. Your dump shows no other index on doctor_id,
    // so MySQL's foreign key currently depends on doctor_time_unique.
    Schema::table('appointments', function (Blueprint $table) {
        $table->index(['doctor_id', 'appointment_time'], 'appointments_doctor_time_index');
        $table->index('appointment_time');
        $table->index('status');
    });

    Schema::table('appointments', function (Blueprint $table) {
        $table->dropUnique('doctor_time_unique');   // it broke rebooking cancelled slots
    });
}

public function down(): void
{
    Schema::table('appointments', function (Blueprint $table) {
        $table->unique(['doctor_id', 'appointment_time'], 'doctor_time_unique');
    });

    Schema::table('appointments', function (Blueprint $table) {
        $table->dropIndex('appointments_doctor_time_index');
        $table->dropIndex(['appointment_time']);
        $table->dropIndex(['status']);
    });

    Schema::table('departments', function (Blueprint $table) {
        $table->dropColumn('consultation_fee');
    });
}