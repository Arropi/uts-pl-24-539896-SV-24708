<?php

namespace Tests\Feature;

use App\Models\CoralColony;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoralObservationApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * AC-1: Akses endpoint observasi tanpa token Sanctum ditolak dengan status 401.
     */
    public function test_observation_endpoints_require_authentication(): void
    {
        $colony = CoralColony::factory()->create();

        $this->getJson("/api/coral-colonies/{$colony->id}/observations")
            ->assertStatus(401);

        $this->postJson("/api/coral-colonies/{$colony->id}/observations", [
            'tanggal_observasi' => '2026-11-10',
            'suhu_air_celsius' => 28.5,
            'persentase_hidup' => 90,
        ])->assertStatus(401);
    }

    /**
     * AC-4 (kondisi normal): Observasi suhu <= 30.0 C menyinkronkan persentase_hidup
     * tanpa memaksa status koloni menjadi Pemutihan/Bleaching.
     */
    public function test_can_record_normal_observation_and_sync_colony_without_bleaching(): void
    {
        $user = User::factory()->create();
        $colony = CoralColony::factory()->create([
            'persentase_hidup' => 80,
            'status_kesehatan' => 'Sehat',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-05',
                'suhu_air_celsius' => 28.5,
                'persentase_hidup' => 92,
                'catatan' => 'Pertumbuhan cabang baru terlihat stabil.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.coral_colony_id', $colony->id)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.tanggal_observasi', '2026-11-05')
            ->assertJsonPath('data.persentase_hidup', 92)
            ->assertJsonPath('colony.persentase_hidup', 92)
            ->assertJsonPath('colony.status_kesehatan', 'Sehat');

        $this->assertDatabaseHas('coral_observations', [
            'coral_colony_id' => $colony->id,
            'user_id' => $user->id,
            'tanggal_observasi' => '2026-11-05',
            'persentase_hidup' => 92,
        ]);

        $this->assertDatabaseHas('coral_colonies', [
            'id' => $colony->id,
            'persentase_hidup' => 92,
            'status_kesehatan' => 'Sehat',
        ]);
    }

    /**
     * AC-4 (stres termal): Observasi dengan suhu > 30.0 C otomatis mengubah
     * status_kesehatan koloni induk menjadi Pemutihan/Bleaching dan menyinkronkan persentase_hidup.
     */
    public function test_thermal_stress_above_30c_automatically_marks_colony_as_bleaching(): void
    {
        $user = User::factory()->create();
        $colony = CoralColony::factory()->create([
            'persentase_hidup' => 90,
            'status_kesehatan' => 'Sehat',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-18',
                'suhu_air_celsius' => 31.2,
                'persentase_hidup' => 65,
                'catatan' => 'Anomali panas permukaan memicu pemutihan awal.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('colony.persentase_hidup', 65)
            ->assertJsonPath('colony.status_kesehatan', 'Pemutihan/Bleaching');

        $this->assertDatabaseHas('coral_colonies', [
            'id' => $colony->id,
            'persentase_hidup' => 65,
            'status_kesehatan' => 'Pemutihan/Bleaching',
        ]);
    }

    /**
     * AC-2: Duplikasi tanggal observasi pada koloni yang sama ditolak 422.
     */
    public function test_duplicate_observation_date_for_same_colony_returns_422(): void
    {
        $user = User::factory()->create();
        $colony = CoralColony::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-10',
                'suhu_air_celsius' => 28.0,
                'persentase_hidup' => 88,
            ])
            ->assertStatus(201);

        $duplicate = $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-10',
                'suhu_air_celsius' => 28.2,
                'persentase_hidup' => 86,
            ]);

        $duplicate->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_observasi']);

        $this->assertDatabaseCount('coral_observations', 1);
    }

    /**
     * AC-3 (aturan bisnis): Observasi ke-4 pada koloni dan bulan kalender yang sama ditolak 422,
     * sedangkan observasi pada bulan berikutnya tetap diperbolehkan (201).
     */
    public function test_fourth_observation_in_same_calendar_month_is_rejected_with_422(): void
    {
        $user = User::factory()->create();
        $colony = CoralColony::factory()->create();

        foreach (['2026-11-02', '2026-11-10', '2026-11-20'] as $date) {
            $this->actingAs($user, 'sanctum')
                ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                    'tanggal_observasi' => $date,
                    'suhu_air_celsius' => 28.5,
                    'persentase_hidup' => 85,
                ])
                ->assertStatus(201);
        }

        $fourthResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-28',
                'suhu_air_celsius' => 28.7,
                'persentase_hidup' => 84,
            ]);

        $fourthResponse->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_observasi']);

        $this->assertDatabaseCount('coral_observations', 3);

        // Bulan berikutnya tetap diizinkan
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-12-01',
                'suhu_air_celsius' => 28.4,
                'persentase_hidup' => 86,
            ])
            ->assertStatus(201);

        $this->assertDatabaseCount('coral_observations', 4);
    }

    /**
     * Daftar observasi diurutkan terbaru dan koloni tidak ditemukan menghasilkan 404.
     */
    public function test_can_list_observations_ordered_by_latest_date_and_returns_404_for_missing_colony(): void
    {
        $user = User::factory()->create();
        $colony = CoralColony::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-01',
                'suhu_air_celsius' => 28.0,
                'persentase_hidup' => 80,
            ])
            ->assertStatus(201);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/coral-colonies/{$colony->id}/observations", [
                'tanggal_observasi' => '2026-11-15',
                'suhu_air_celsius' => 29.0,
                'persentase_hidup' => 84,
            ])
            ->assertStatus(201);

        $listResponse = $this->actingAs($user, 'sanctum')
            ->getJson("/api/coral-colonies/{$colony->id}/observations");

        $listResponse->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tanggal_observasi', '2026-11-15')
            ->assertJsonPath('data.1.tanggal_observasi', '2026-11-01');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/coral-colonies/999999/observations')
            ->assertStatus(404);
    }
}
