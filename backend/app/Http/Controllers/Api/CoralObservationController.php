<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoralColony;
use App\Models\CoralObservation;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CoralObservationController extends Controller
{
    public const MAX_OBSERVATIONS_PER_MONTH = 3;

    public const THERMAL_STRESS_THRESHOLD_CELSIUS = 30.0;

    /**
     * List observation logs for a coral colony ordered by latest observation date.
     */
    public function index(string $coralColony): JsonResponse
    {
        $colony = CoralColony::find($coralColony);

        if (! $colony) {
            return response()->json([
                'message' => 'Coral colony not found.',
            ], 404);
        }

        $observations = $colony->observations()
            ->with('observer:id,name')
            ->orderByDesc('tanggal_observasi')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'message' => 'Coral observations retrieved successfully.',
            'colony' => [
                'id' => $colony->id,
                'kode_fragmen' => $colony->kode_fragmen,
                'spesies_ilmiah' => $colony->spesies_ilmiah,
                'persentase_hidup' => $colony->persentase_hidup,
                'status_kesehatan' => $colony->status_kesehatan,
            ],
            'data' => $observations,
        ], 200);
    }

    /**
     * Store a new field observation and atomically sync parent colony health.
     */
    public function store(Request $request, string $coralColony): JsonResponse
    {
        $colony = CoralColony::find($coralColony);

        if (! $colony) {
            return response()->json([
                'message' => 'Coral colony not found.',
            ], 404);
        }

        try {
            $validated = $request->validate(
                [
                    'tanggal_observasi' => [
                        'required',
                        'date_format:Y-m-d',
                        Rule::unique('coral_observations', 'tanggal_observasi')
                            ->where(fn ($query) => $query->where('coral_colony_id', $colony->id)),
                    ],
                    'suhu_air_celsius' => 'required|numeric|between:15,40',
                    'persentase_hidup' => 'required|integer|between:0,100',
                    'catatan' => 'nullable|string|max:1000',
                ],
                [
                    'tanggal_observasi.unique' => 'Observasi untuk koloni ini pada tanggal tersebut sudah tercatat.',
                ]
            );
        } catch (ValidationException $e) {
            Log::channel('stdout')->warning('coral_observation.validation_failed', [
                'event' => 'coral_observation.validation_failed',
                'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
                'action' => 'store_coral_observation',
                'coral_colony_id' => $colony->id,
                'reason' => 'invalid_input',
                'failed_fields' => array_keys($e->errors()),
            ]);
            throw $e;
        }

        $observationDate = Carbon::createFromFormat('Y-m-d', $validated['tanggal_observasi']);
        $monthStart = $observationDate->copy()->startOfMonth()->toDateString();
        $monthEnd = $observationDate->copy()->endOfMonth()->toDateString();

        $monthlyCount = $colony->observations()
            ->whereBetween('tanggal_observasi', [$monthStart, $monthEnd])
            ->count();

        if ($monthlyCount >= self::MAX_OBSERVATIONS_PER_MONTH) {
            Log::channel('stdout')->warning('coral_observation.monthly_quota_exceeded', [
                'event' => 'coral_observation.monthly_quota_exceeded',
                'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
                'action' => 'store_coral_observation',
                'coral_colony_id' => $colony->id,
                'reason' => 'monthly_quota_reached',
                'month' => $observationDate->format('Y-m'),
            ]);

            throw ValidationException::withMessages([
                'tanggal_observasi' => [
                    'Kuota observasi koloni pada bulan ini sudah mencapai batas maksimal 3 kali.',
                ],
            ]);
        }

        $thermalStressTriggered = (float) $validated['suhu_air_celsius'] > self::THERMAL_STRESS_THRESHOLD_CELSIUS;

        $observation = DB::transaction(function () use ($request, $colony, $validated, $thermalStressTriggered): CoralObservation {
            $created = CoralObservation::create([
                'coral_colony_id' => $colony->id,
                'user_id' => $request->user()->id,
                'tanggal_observasi' => $validated['tanggal_observasi'],
                'suhu_air_celsius' => $validated['suhu_air_celsius'],
                'persentase_hidup' => $validated['persentase_hidup'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $colony->persentase_hidup = (int) $validated['persentase_hidup'];
            if ($thermalStressTriggered) {
                $colony->status_kesehatan = 'Pemutihan/Bleaching';
            }
            $colony->save();

            return $created->load('observer:id,name');
        });

        Log::channel('stdout')->info('coral_observation.created', [
            'event' => 'coral_observation.created',
            'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
            'action' => 'store_coral_observation',
            'coral_colony_id' => $colony->id,
            'resource_id' => $observation->id,
            'thermal_stress_triggered' => $thermalStressTriggered,
        ]);

        return response()->json([
            'message' => 'Coral observation recorded successfully.',
            'data' => $observation,
            'colony' => [
                'id' => $colony->id,
                'kode_fragmen' => $colony->kode_fragmen,
                'spesies_ilmiah' => $colony->spesies_ilmiah,
                'persentase_hidup' => $colony->persentase_hidup,
                'status_kesehatan' => $colony->status_kesehatan,
            ],
        ], 201);
    }
}
