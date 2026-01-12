<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('salons', function (Blueprint $table) {
            if (!Schema::hasColumn('salons', 'address')) {
                $table->string('address', 255)->nullable()->after('lng');
            }
            if (!Schema::hasColumn('salons', 'photos')) {
                $table->json('photos')->nullable()->after('schedule');
            }
            if (!Schema::hasColumn('salons', 'videos')) {
                $table->json('videos')->nullable()->after('photos');
            }
        });
    }

    public function down(): void
    {
        Schema::table('salons', function (Blueprint $table) {
            if (Schema::hasColumn('salons', 'videos')) {
                $table->dropColumn('videos');
            }
            if (Schema::hasColumn('salons', 'photos')) {
                $table->dropColumn('photos');
            }
            if (Schema::hasColumn('salons', 'address')) {
                $table->dropColumn('address');
            }
        });
    }
};
