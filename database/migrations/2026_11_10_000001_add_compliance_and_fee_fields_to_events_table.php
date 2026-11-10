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
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('fee')->nullable()->default(null)->change();

            if (! Schema::hasColumn('events', 'fee_description')) {
                $table->text('fee_description')->nullable()->after('fee');
            }

            if (! Schema::hasColumn('events', 'fee_note')) {
                $table->text('fee_note')->nullable()->after('fee_description');
            }

            if (! Schema::hasColumn('events', 'requirements')) {
                $table->text('requirements')->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('fee')->default(0)->change();

            $columnsToDrop = [];
            if (Schema::hasColumn('events', 'fee_description')) {
                $columnsToDrop[] = 'fee_description';
            }
            if (Schema::hasColumn('events', 'fee_note')) {
                $columnsToDrop[] = 'fee_note';
            }
            if (Schema::hasColumn('events', 'requirements')) {
                $columnsToDrop[] = 'requirements';
            }

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
