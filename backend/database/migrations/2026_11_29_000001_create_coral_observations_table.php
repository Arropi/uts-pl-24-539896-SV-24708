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
        Schema::create('coral_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coral_colony_id')
                ->constrained('coral_colonies')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->date('tanggal_observasi');
            $table->decimal('suhu_air_celsius', 4, 1);
            $table->unsignedTinyInteger('persentase_hidup');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(
                ['coral_colony_id', 'tanggal_observasi'],
                'coral_observations_colony_date_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coral_observations');
    }
};
