<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LocationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $locations = Location::where('activo', true)->orderBy('sucursal')->get();
            return response()->json($locations, 200);
        } catch (\Exception $e) {
            \Log::error('Error en LocationController@index: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al obtener las ubicaciones'
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sucursal' => 'required|string|max:100',
            'seccion_sucursal' => 'required|string|max:100',
            'estante' => 'required|string|max:50',
            'seccion_estante' => 'required|string|max:50',
            'codigo_ubicacion' => 'required|string|unique:locations,codigo_ubicacion',
            'descripcion' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'details' => $validator->errors()
            ], 422);
        }

        try {
            $location = Location::create($validator->validated());
            return response()->json($location, 201);
        } catch (\Exception $e) {
            \Log::error('Error en LocationController@store: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al crear la ubicación'
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $location = Location::find($id);
            if (!$location) {
                return response()->json(['error' => 'Ubicación no encontrada'], 404);
            }
            return response()->json($location, 200);
        } catch (\Exception $e) {
            \Log::error('Error en LocationController@show: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al obtener la ubicación'
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $location = Location::find($id);
            if (!$location) {
                return response()->json(['error' => 'Ubicación no encontrada'], 404);
            }

            $validator = Validator::make($request->all(), [
                'sucursal' => 'required|string|max:100',
                'seccion_sucursal' => 'required|string|max:100',
                'estante' => 'required|string|max:50',
                'seccion_estante' => 'required|string|max:50',
                'codigo_ubicacion' => 'required|string|unique:locations,codigo_ubicacion,' . $id,
                'descripcion' => 'nullable|string',
                'activo' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Error de validación',
                    'details' => $validator->errors()
                ], 422);
            }

            $location->update($validator->validated());
            return response()->json($location, 200);

        } catch (\Exception $e) {
            \Log::error('Error en LocationController@update: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al actualizar la ubicación'
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $location = Location::find($id);
            if (!$location) {
                return response()->json(['error' => 'Ubicación no encontrada'], 404);
            }

            // En lugar de eliminar, marcar como inactivo (eliminación suave)
            $location->update(['activo' => false]);
            
            return response()->json([
                'message' => 'Ubicación desactivada exitosamente'
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Error en LocationController@destroy: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al eliminar la ubicación'
            ], 500);
        }
    }

    /**
     * Search locations
     */
    public function search(Request $request)
    {
        try {
            $search = $request->input('search');
            
            $query = Location::query();

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('sucursal', 'LIKE', "%$search%")
                      ->orWhere('seccion_sucursal', 'LIKE', "%$search%")
                      ->orWhere('estante', 'LIKE', "%$search%")
                      ->orWhere('seccion_estante', 'LIKE', "%$search%")
                      ->orWhere('codigo_ubicacion', 'LIKE', "%$search%")
                      ->orWhere('descripcion', 'LIKE', "%$search%");
                });
            }

            $locations = $query->where('activo', true)->orderBy('sucursal')->get();
            return response()->json($locations, 200);

        } catch (\Exception $e) {
            \Log::error('Error en LocationController@search: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error en la búsqueda'
            ], 500);
        }
    }

    /**
     * Get locations count
     */
    public function count()
    {
        try {
            $count = Location::where('activo', true)->count();
            return response()->json(['count' => $count], 200);
        } catch (\Exception $e) {
            \Log::error('Error en LocationController@count: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al obtener el conteo'
            ], 500);
        }
    }
}