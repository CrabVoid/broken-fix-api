<?php

namespace App\Http\Controllers;

use App\Services\ApplicationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(
        private ApplicationService $applicationService
    ) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'internship_id' => 'required|integer|exists:internships,id',
            'motivation_letter' => 'nullable|string|max:5000',
        ]);

        try {
            $application = $this->applicationService->createApplication(
                $request->input('user_id'),
                $request->input('internship_id'),
                $request->input('motivation_letter')
            );

            return response()->json([
                'message' => 'Pieteikums veiksmīgi izveidots',
                'data' => $application->load(['user', 'internship', 'group']),
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Kļūda izveidojot pieteikumu',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Create application using database procedure
     */
    public function storeUsingProcedure(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'internship_id' => 'required|integer|exists:internships,id',
            'motivation_letter' => 'nullable|string|max:5000',
        ]);

        try {
            $userId = $request->input('user_id');
            $internshipId = $request->input('internship_id');
            $motivationLetter = $request->input('motivation_letter');

            // Call database procedure
            $result = \DB::select('CALL create_application_proc(?, ?, ?, @result_id, @error_message)', [
                $userId,
                $internshipId,
                $motivationLetter,
            ]);

            // Get the output variables
            $output = \DB::select('SELECT @result_id as result_id, @error_message as error_message');

            $resultId = $output[0]->result_id;
            $errorMessage = $output[0]->error_message;

            if ($errorMessage) {
                return response()->json([
                    'message' => 'Kļūda izveidojot pieteikumu',
                    'error' => $errorMessage,
                ], 422);
            }

            $application = \App\Models\Application::find($resultId);

            return response()->json([
                'message' => 'Pieteikums veiksmīgi izveidots (izmantojot datubāzes procedūru)',
                'data' => $application->load(['user', 'internship', 'group']),
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Kļūda izsaucot procedūru',
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
