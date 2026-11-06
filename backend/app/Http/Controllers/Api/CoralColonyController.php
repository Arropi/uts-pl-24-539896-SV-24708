<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoralColony;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CoralColonyController extends Controller
{
    /**
     * Display a listing of coral colonies.
     */
    public function index()
    {
        $colonies = CoralColony::query()->latest()->get();

        return response()->json([
            'message' => 'Coral colonies retrieved successfully.',
            'data' => $colonies,
        ], 200);
    }

    /**
     * Store a newly created coral colony in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'kode_fragmen' => 'required|string|max:50|unique:coral_colonies,kode_fragmen',
                'spesies_ilmiah' => 'required|string|max:255',
                'zona_terumbu' => 'required|string|max:255',
                'kedalaman_meter' => 'required|numeric|min:0',
                'persentase_hidup' => 'required|integer|between:0,100',
                'status_kesehatan' => 'required|string|max:100',
                'catatan_observasi' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            Log::channel('stdout')->warning('coral_colony.validation_failed', [
                'event' => 'coral_colony.validation_failed',
                'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
                'action' => 'store_coral_colony',
                'reason' => 'invalid_input',
                'failed_fields' => array_keys($e->errors()),
            ]);
            throw $e;
        }

        try {
            $colony = CoralColony::create($validated);
        } catch (QueryException $e) {
            Log::channel('stdout')->error('coral_colony.db_failure', [
                'event' => 'coral_colony.db_failure',
                'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
                'action' => 'store_coral_colony',
                'reason' => 'database_unreachable_or_query_failed',
                'exception' => get_class($e),
                'sql_state' => $e->errorInfo[0] ?? null,
                'error_code' => $e->errorInfo[1] ?? null,
            ]);
            $request->attributes->set('db_failure_logged', true);
            throw $e;
        }

        Log::channel('stdout')->info('coral_colony.created', [
            'event' => 'coral_colony.created',
            'actor' => ['user_id' => $request->user()?->id ?? 'guest'],
            'action' => 'store_coral_colony',
            'reason' => 'saved_successfully',
            'resource_id' => $colony->id,
        ]);

        return response()->json([
            'message' => 'Coral colony created successfully.',
            'data' => $colony,
        ], 201);
    }

    /**
     * Display the specified coral colony.
     */
    public function show(string $id)
    {
        $colony = CoralColony::find($id);

        if (! $colony) {
            return response()->json([
                'message' => 'Coral colony not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Coral colony retrieved successfully.',
            'data' => $colony,
        ], 200);
    }

    /**
     * Update the specified coral colony in storage.
     */
    public function update(Request $request, string $id)
    {
        $colony = CoralColony::find($id);

        if (! $colony) {
            return response()->json([
                'message' => 'Coral colony not found.',
            ], 404);
        }

        $validated = $request->validate([
            'kode_fragmen' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('coral_colonies', 'kode_fragmen')->ignore($colony->id),
            ],
            'spesies_ilmiah' => 'sometimes|required|string|max:255',
            'zona_terumbu' => 'sometimes|required|string|max:255',
            'kedalaman_meter' => 'sometimes|required|numeric|min:0',
            'persentase_hidup' => 'sometimes|required|integer|between:0,100',
            'status_kesehatan' => 'sometimes|required|string|max:100',
            'catatan_observasi' => 'nullable|string',
        ]);

        $colony->update($validated);

        return response()->json([
            'message' => 'Coral colony updated successfully.',
            'data' => $colony,
        ], 200);
    }

    /**
     * Remove the specified coral colony from storage.
     */
    public function destroy(string $id)
    {
        $colony = CoralColony::find($id);

        if (! $colony) {
            return response()->json([
                'message' => 'Coral colony not found.',
            ], 404);
        }

        $colony->delete();

        return response()->json([
            'message' => 'Coral colony deleted successfully.',
        ], 200);
    }
}
