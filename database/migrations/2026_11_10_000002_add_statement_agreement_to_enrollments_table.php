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
        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'statement_agreed')) {
                $table->boolean('statement_agreed')->default(false)->after('status');
            }

            if (! Schema::hasColumn('enrollments', 'statement_agreed_at')) {
                $table->timestamp('statement_agreed_at')->nullable()->after('statement_agreed');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $columnsToDrop = [];
            if (Schema::hasColumn('enrollments', 'statement_agreed')) {
                $columnsToDrop[] = 'statement_agreed';
            }
            if (Schema::hasColumn('enrollments', 'statement_agreed_at')) {
                $columnsToDrop[] = 'statement_agreed_at';
            }

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
