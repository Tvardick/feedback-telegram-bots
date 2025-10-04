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
        Schema::table('buttons', function (Blueprint $table) {
            $table->string('bot_type')->default('informer')->after('name');
            $table->integer('columns')->default(1)->after('buttons');
            $table->boolean('is_active')->default(true)->after('columns');

            $table->unique(['name', 'bot_type']);
        });

        Schema::table('description_buttons', function (Blueprint $table) {
            $table->string('bot_type')->default('informer')->after('name');
            $table->integer('columns')->default(1)->after('description');
            $table->boolean('is_active')->default(true)->after('columns');

            $table->unique(['name', 'bot_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buttons', function (Blueprint $table) {
            $table->dropColumn(['bot_type', 'columns', 'is_active']);
            $table->dropUnique(['name', 'bot_type']);

            $table->unique(['name']);
        });

        Schema::table('description_buttons', function (Blueprint $table) {
            $table->dropColumn(['bot_type', 'columns']);
            $table->dropUnique(['name', 'bot_type']);

            $table->unique(['name']);
        });
    }
};
