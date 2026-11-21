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
        // 1. Kolom catatan kebijakan pembatalan khusus pada kegiatan
        Schema::table('events', function (Blueprint $table) {
            $table->text('refund_policy_note')->nullable()->after('fee_note');
        });

        // 2. Kolom pengajuan pembatalan oleh peserta pada enrollment
        Schema::table('enrollments', function (Blueprint $table) {
            $table->text('cancellation_reason')->nullable()->after('admin_notes');
            $table->string('cancellation_status', 32)->nullable()->after('cancellation_reason'); // diajukan, disetujui, ditolak
            $table->timestamp('cancelled_at')->nullable()->after('cancellation_status');
            $table->foreignId('cancellation_reviewed_by')->nullable()->constrained('users')->nullOnDelete()->after('cancelled_at');
            $table->timestamp('cancellation_reviewed_at')->nullable()->after('cancellation_reviewed_by');
            $table->text('cancellation_admin_notes')->nullable()->after('cancellation_reviewed_at');
        });

        // 3. Tabel pencatatan pengembalian dana (refunds)
        // PERHATIAN: Sistem TIDAK menyimpan nomor rekening peserta (dilakukan via dasbor Midtrans atau manual transfer)
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->unsignedInteger('amount');
            $table->text('reason');
            $table->string('type', 32); // ditolak_panitia, dibatalkan_peserta, kegiatan_dibatalkan, ganda
            $table->string('status', 32)->default('perlu_dikembalikan')->index(); // perlu_dikembalikan, diproses, selesai

            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['payment_id', 'status']);
            $table->index(['enrollment_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refunds');

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['cancellation_reviewed_by']);
            $table->dropColumn([
                'cancellation_reason',
                'cancellation_status',
                'cancelled_at',
                'cancellation_reviewed_by',
                'cancellation_reviewed_at',
                'cancellation_admin_notes',
            ]);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('refund_policy_note');
        });
    }
};

