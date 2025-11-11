<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SupplierController extends Controller
{
    // GET all suppliers with filters
    public function index(Request $request)
    {
        $query = Supplier::query();
        
        // Filtrar por nombre si se proporciona
        if ($request->has('search') && $request->search != '') {
            $query->where('nombre_razon_social', 'like', '%' . $request->search . '%')
                  ->orWhere('rfc_identificacion_fiscal', 'like', '%' . $request->search . '%')
                  ->orWhere('codigo_proveedor', 'like', '%' . $request->search . '%');
        }
        
        // Filtrar por tipo de proveedor si se proporciona
        if ($request->has('tipo_proveedor') && $request->tipo_proveedor != '') {
            $query->where('tipo_proveedor', $request->tipo_proveedor);
        }
        
        // Ordenar
        if ($request->has('order')) {
            switch ($request->order) {
                case 'recent':
                    $query->orderBy('created_at', 'desc');
                    break;
                case 'oldest':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'asc':
                    $query->orderBy('nombre_razon_social', 'asc');
                    break;
                case 'desc':
                    $query->orderBy('nombre_razon_social', 'desc');
                    break;
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }
        
        $suppliers = $query->get();
        return response()->json($suppliers);
    }

    public function SearchSupplier(Request $request)
    {
        $search = $request->input('search');

        if ($search) {
            $suppliers = Supplier::where('nombre_razon_social', 'like', "%{$search}%")
                ->orWhere('rfc_identificacion_fiscal', 'like', "%{$search}%")
                ->orWhere('codigo_proveedor', 'like', "%{$search}%")
                ->orWhere('telefono_principal', 'like', "%{$search}%")
                ->orWhere('correo_electronico', 'like', "%{$search}%")
                ->orWhere('persona_contacto', 'like', "%{$search}%")
                ->get();
        } else {
            $suppliers = Supplier::all();
        }

        return response()->json($suppliers);
    }

    // GET a single supplier by id
    public function show($id)
    {
        $supplier = Supplier::find($id);
        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }
        return response()->json($supplier);
    }

    // POST a new supplier
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'codigo_proveedor' => 'required|unique:suppliers,codigo_proveedor',
            'nombre_razon_social' => 'required|string|max:255',
            'rfc_identificacion_fiscal' => 'required|unique:suppliers,rfc_identificacion_fiscal',
            'tipo_proveedor' => 'required|string',
            'telefono_principal' => 'required|string|max:20',
            'correo_electronico' => 'required|email|unique:suppliers,correo_electronico',
            'persona_contacto' => 'required|string|max:255',
            'telefono_secundario' => 'nullable|string|max:20',
            'correo_secundario' => 'nullable|email',
            'informacion_comercial' => 'nullable|string',
            'horarios_atencion' => 'required|string|max:255',
            'cuenta_bancaria' => 'required|string|max:255',
            'metodos_pago' => 'required|string|max:255',
            'plazos_credito' => 'required|integer|min:0',
            'direccion' => 'required|string|max:500',
            'archivo_adjunto_csf' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:5120',
            'opinion_cumplimiento' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->except(['archivo_adjunto_csf', 'opinion_cumplimiento']);
            $supplier = new Supplier($data);

            // Manejo de archivo CSF
            if ($request->hasFile('archivo_adjunto_csf')) {
                $csfPath = $request->file('archivo_adjunto_csf')->store('suppliers/csf', 'public');
                $supplier->archivo_adjunto_csf = $csfPath;
                $supplier->fecha_vigencia_csf = now()->addDays(365); // 1 año por defecto
            }

            // Manejo de archivo de opinión
            if ($request->hasFile('opinion_cumplimiento')) {
                $opinionPath = $request->file('opinion_cumplimiento')->store('suppliers/opiniones', 'public');
                $supplier->opinion_cumplimiento = $opinionPath;
                $supplier->fecha_vigencia_opinion = now()->addDays(365); // 1 año por defecto
            }

            $supplier->save();

            return response()->json($supplier, 201);
        } catch (\Exception $e) {
            Log::error('Error al crear proveedor: ' . $e->getMessage());
            return response()->json(['message' => 'Error al crear el proveedor'], 500);
        }
    }

    // PUT or PATCH update a supplier
    public function update(Request $request, $id)
    {
        $supplier = Supplier::find($id);
        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'codigo_proveedor' => 'required|unique:suppliers,codigo_proveedor,' . $id,
            'nombre_razon_social' => 'required|string|max:255',
            'rfc_identificacion_fiscal' => 'required|unique:suppliers,rfc_identificacion_fiscal,' . $id,
            'tipo_proveedor' => 'required|string',
            'telefono_principal' => 'required|string|max:20',
            'correo_electronico' => 'required|email|unique:suppliers,correo_electronico,' . $id,
            'persona_contacto' => 'required|string|max:255',
            'telefono_secundario' => 'nullable|string|max:20',
            'correo_secundario' => 'nullable|email',
            'informacion_comercial' => 'nullable|string',
            'horarios_atencion' => 'required|string|max:255',
            'cuenta_bancaria' => 'required|string|max:255',
            'metodos_pago' => 'required|string|max:255',
            'plazos_credito' => 'required|integer|min:0',
            'direccion' => 'required|string|max:500',
            'archivo_adjunto_csf' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:5120',
            'opinion_cumplimiento' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = $request->except(['archivo_adjunto_csf', 'opinion_cumplimiento']);

            // Manejo de archivo CSF
            if ($request->hasFile('archivo_adjunto_csf')) {
                // Eliminar archivo anterior si existe
                if ($supplier->archivo_adjunto_csf) {
                    Storage::disk('public')->delete($supplier->archivo_adjunto_csf);
                }
                $csfPath = $request->file('archivo_adjunto_csf')->store('suppliers/csf', 'public');
                $data['archivo_adjunto_csf'] = $csfPath;
                $data['fecha_vigencia_csf'] = now()->addDays(365);
            }

            // Manejo de archivo de opinión
            if ($request->hasFile('opinion_cumplimiento')) {
                // Eliminar archivo anterior si existe
                if ($supplier->opinion_cumplimiento) {
                    Storage::disk('public')->delete($supplier->opinion_cumplimiento);
                }
                $opinionPath = $request->file('opinion_cumplimiento')->store('suppliers/opiniones', 'public');
                $data['opinion_cumplimiento'] = $opinionPath;
                $data['fecha_vigencia_opinion'] = now()->addDays(365);
            }

            $supplier->update($data);

            return response()->json($supplier);
        } catch (\Exception $e) {
            Log::error('Error al actualizar proveedor: ' . $e->getMessage());
            return response()->json(['message' => 'Error al actualizar el proveedor'], 500);
        }
    }

    // DELETE a supplier
    public function destroy($id)
    {
        $supplier = Supplier::find($id);
        if (!$supplier) {
            return response()->json(['message' => 'Supplier not found'], 404);
        }

        // Verificar si el proveedor está relacionado con otros registros
        if ($supplier->products()->exists()) {
            return response()->json(['message' => 'El proveedor está relacionado con productos y no puede ser eliminado'], 400);
        }

        // Eliminar archivos adjuntos
        if ($supplier->archivo_adjunto_csf) {
            Storage::disk('public')->delete($supplier->archivo_adjunto_csf);
        }
        if ($supplier->opinion_cumplimiento) {
            Storage::disk('public')->delete($supplier->opinion_cumplimiento);
        }

        $supplier->delete();
        return response()->json(['message' => 'Supplier deleted successfully']);
    }

    // Bulk delete suppliers
    public function deleteSelected(Request $request)
    {
        $selectedIds = $request->input('selected_ids');

        if (empty($selectedIds)) {
            return response()->json(['message' => 'No suppliers selected'], 400);
        }

        try {
            $suppliers = Supplier::whereIn('id', $selectedIds)->get();

            foreach ($suppliers as $supplier) {
                // Eliminar archivos adjuntos
                if ($supplier->archivo_adjunto_csf) {
                    Storage::disk('public')->delete($supplier->archivo_adjunto_csf);
                }
                if ($supplier->opinion_cumplimiento) {
                    Storage::disk('public')->delete($supplier->opinion_cumplimiento);
                }
            }

            Supplier::destroy($selectedIds);

            return response()->json(['message' => 'Suppliers deleted successfully']);
        } catch (\Exception $e) {
            Log::error('Error deleting suppliers: ' . $e->getMessage());
            return response()->json(['message' => 'Error deleting suppliers'], 500);
        }
    }
}