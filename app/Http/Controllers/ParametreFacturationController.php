<?php

namespace App\Http\Controllers;

use App\Models\ParametreFacturation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ParametreFacturationController extends Controller
{
    /**
     * Afficher la page des paramètres de facturation
     */
    public function index()
    {
        return Inertia::render('viewsExSafe/ParametresFacturation');
    }

    /**
     * Récupérer le paramètre actuel
     */
    public function get()
    {
        try {
            $parametre = ParametreFacturation::getParametre();

            return response()->json([
                'success' => true,
                'data' => $parametre ?? ['facturation_ttc' => false]
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération du paramètre de facturation: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du paramètre'
            ], 500);
        }
    }

    /**
     * Mettre à jour le paramètre de facturation
     */
    public function update(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'facturation_ttc' => 'required|boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors()
                ], 422);
            }

            $parametre = ParametreFacturation::setFacturationTTC($request->facturation_ttc);

            Log::info('Paramètre de facturation mis à jour', [
                'facturation_ttc' => $parametre->facturation_ttc
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètre mis à jour avec succès',
                'data' => $parametre
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du paramètre de facturation: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du paramètre'
            ], 500);
        }
    }
}
