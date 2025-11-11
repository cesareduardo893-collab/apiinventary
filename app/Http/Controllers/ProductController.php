<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use App\Models\Supplier;
use App\Models\Project;
use Exception;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller {
    /**
     * Devuelve todos los productos.
     *
     * @return \Illuminate\Http\Response
     */
    public function index() {
        try {
            $products = Product::with(['category', 'supplier', 'ubicacion'])
                ->withSum(['loans' => function($query) {
                    $query->where('status', 1); // Solo préstamos activos
                }], 'quantity')
                ->latest()
                ->get();
            return response()->json($products, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener productos: ' . $e->getMessage()], 500);
        }
    }

    // conteo de productos
    public function getCountProducts() {
        try {
            $count = Product::count();
            $formattedCount = number_format($count, 0, '.', ',');
            return response()->json(['count' => $formattedCount], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al contar productos: ' . $e->getMessage()], 500);
        }
    }

    // GET de categorias, proveedores y ubicaciones
    public function getCategoryProducts() {
        try {
            $categories = Category::orderBy('name')->get();
            
            // CORREGIDO: Usando la columna correcta 'nombre_razon_social'
            $suppliers = Supplier::orderBy('nombre_razon_social', 'asc')->get();
            
            $locations = Location::where('activo', true)->orderBy('sucursal')->get();

            return response()->json([
                'categories' => $categories,
                'suppliers' => $suppliers,
                'locations' => $locations
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener datos: ' . $e->getMessage()], 500);
        }
    }

    // GET de proyectos
    public function getprojects() {
        try {
            $projects = Project::orderBy('name')->get();
            return response()->json($projects, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener proyectos: ' . $e->getMessage()], 500);
        }
    }

    public function SearchGet(Request $request) {
        try {
            // Obtener el parámetro de búsqueda desde la solicitud
            $search = $request->input('search');
            $categories = Category::orderBy('id')->get();
            
            // CORREGIDO: Usando la columna correcta 'nombre_razon_social'
            $suppliers = Supplier::orderBy('nombre_razon_social', 'asc')->get();
            
            $locations = Location::where('activo', true)->orderBy('sucursal')->get();

            // Crear la consulta base con las relaciones
            $query = Product::with(['category', 'supplier', 'ubicacion'])
                ->withSum(['loans' => function($query) {
                    $query->where('status', 1); // Solo préstamos activos
                }], 'quantity')
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
                ->leftJoin('locations', 'products.location_id', '=', 'locations.id')
                ->select('products.*');

            // Si el parámetro de búsqueda está presente, filtrar los productos
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('products.name', 'LIKE', "%$search%")
                        ->orWhere('products.category_id', 'LIKE', "%$search%")
                        ->orWhere('products.price', 'LIKE', "%$search%")
                        ->orWhere('products.description', 'LIKE', "%$search%")
                        ->orWhere('products.observations', 'LIKE', "%$search%")
                        ->orWhere('products.quantity', 'LIKE', "%$search%")
                        ->orWhere('products.model', 'LIKE', "%$search%")
                        ->orWhere('products.brand', 'LIKE', "%$search%")
                        ->orWhere('products.serie', 'LIKE', "%$search%")
                        ->orWhere('categories.name', 'LIKE', "%$search%")
                        ->orWhere('suppliers.nombre_razon_social', 'LIKE', "%$search%") // CORREGIDO: 'nombre_razon_social'
                        ->orWhere('locations.sucursal', 'LIKE', "%$search%")
                        ->orWhere('locations.seccion_sucursal', 'LIKE', "%$search%")
                        ->orWhere('locations.estante', 'LIKE', "%$search%")
                        ->orWhere('locations.seccion_estante', 'LIKE', "%$search%");
                });
            }

            // Ejecutar la consulta y ordenar por la fecha de creación
            $products = $query->latest('products.created_at')->get();

            return response()->json($products, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error en la búsqueda: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Crea un nuevo producto.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request) {
        // Validar los datos de entrada
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:50',
                'model' => 'nullable|string|max:50',
                'measurement_unit' => 'nullable|string|max:15',
                'brand' => 'nullable|string|max:50',
                'quantity' => 'required|integer',
                'description' => 'nullable|string',
                'price' => 'required|numeric|between:0,999999.99',
                'profile_image' => 'nullable|file|max:2048|mimes:jpeg,png,gif,svg',
                'serie' => 'nullable|string|max:40',
                'observations' => 'nullable|string|max:50',
                'location_id' => 'nullable|exists:locations,id',
                'category_id' => 'required|exists:categories,id',
                'supplier_id' => 'nullable|exists:suppliers,id',
            ]);

            DB::beginTransaction();

            // Comprobar si la solicitud contiene una imagen
            if ($request->hasFile('profile_image')) {
                $file = $request->file('profile_image');
                $extension = $file->getClientOriginalExtension();
                $new_name = time() . '_1.' . $extension;

                // Mover la nueva imagen a la carpeta public/images
                $file->move(public_path('images'), $new_name);

                // Ruta completa de la nueva imagen
                $imagePath = 'images/' . $new_name;

                // Asignar la ruta de la nueva imagen al campo profile_image
                $validated['profile_image'] = $imagePath;
            }

            // Crear un nuevo producto con los datos validados
            $product = Product::create($validated);

            DB::commit();

            // Devolver una respuesta JSON con el producto creado
            return response()->json($product, 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al crear producto: ' . $e->getMessage()], 400);
        }
    }

    /**
     * Devuelve un producto específico según su ID.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id) {
        try {
            $product = Product::with(['category', 'supplier', 'ubicacion'])
                ->withSum(['loans' => function($query) {
                    $query->where('status', 1); // Solo préstamos activos
                }], 'quantity')
                ->find($id);
                
            if (!$product) {
                return response()->json(['error' => 'Producto no encontrado'], 404);
            }
            return response()->json($product, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener producto: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Actualiza un producto existente según su ID.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id) {
        try {
            // Buscar el producto a actualizar
            $product = Product::findOrFail($id);

            // Validar los datos de entrada
            $validated = $request->validate([
                'name' => 'required|string|max:50',
                'model' => 'nullable|string|max:50',
                'measurement_unit' => 'nullable|string|max:15',
                'brand' => 'nullable|string|max:50',
                'quantity' => 'required|integer',
                'description' => 'nullable|string',
                'price' => 'required|numeric|between:0,999999.99',
                'profile_image' => 'nullable|file|max:2048|mimes:jpeg,png,gif,svg',
                'serie' => 'nullable|string|max:40',
                'observations' => 'nullable|string|max:50',
                'location_id' => 'nullable|exists:locations,id',
                'category_id' => 'required|exists:categories,id',
                'supplier_id' => 'nullable|exists:suppliers,id',
            ]);

            DB::beginTransaction();

            // Comprobar si la solicitud contiene una imagen
            if ($request->hasFile('profile_image')) {
                // Eliminar la imagen anterior si existe
                if ($product->profile_image && File::exists(public_path($product->profile_image))) {
                    File::delete(public_path($product->profile_image));
                }

                // Procesar la nueva imagen
                $file = $request->file('profile_image');
                $extension = $file->getClientOriginalExtension();
                $new_name = time() . '_1.' . $extension;

                // Mover la nueva imagen a la carpeta public/images
                $file->move(public_path('images'), $new_name);

                // Ruta completa de la nueva imagen
                $imagePath = 'images/' . $new_name;

                // Asignar la ruta de la nueva imagen al campo profile_image
                $validated['profile_image'] = $imagePath;
            }

            // Actualizar el producto con los datos validados
            $product->update($validated);

            DB::commit();

            // Devolver una respuesta JSON con el producto actualizado
            return response()->json($product, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al actualizar producto: ' . $e->getMessage()], 400);
        }
    }

    /**
     * Elimina un producto existente según su ID.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id) {
        try {
            $product = Product::find($id);
            if (!$product) {
                return response()->json(['error' => 'Producto no encontrado'], 404);
            }
        
            DB::beginTransaction();
        
            // Elimina el producto primero
            $product->delete();
        
            // Intenta eliminar la imagen si existe
            if ($product->profile_image) {
                $imagePath = public_path($product->profile_image);
                if (File::exists($imagePath)) {
                    if (!File::delete($imagePath)) {
                        // Si la imagen no se puede eliminar, lanza una excepción
                        throw new Exception('No se pudo eliminar la imagen');
                    }
                }
            }
        
            DB::commit();
            return response()->json(['message' => 'Producto eliminado exitosamente'], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al eliminar producto: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtener productos por categoría
     */
    public function getProductsByCategory($category_id) {
        try {
            // CORREGIDO: Usando la columna correcta 'nombre_razon_social'
            $suppliers = Supplier::orderBy('nombre_razon_social', 'asc')->get();
            
            $products = Product::with(['category', 'supplier', 'ubicacion'])
                ->withSum(['loans' => function($query) {
                    $query->where('status', 1); // Solo préstamos activos
                }], 'quantity')
                ->where('category_id', $category_id)
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'products' => $products,
                'suppliers' => $suppliers
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener productos por categoría: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Obtener estadísticas de productos
     */
    public function getProductStats() {
        try {
            $totalProducts = Product::count();
            $totalValue = Product::sum(DB::raw('quantity * price'));
            $lowStockProducts = Product::where('quantity', '<', 10)->count();
            $outOfStockProducts = Product::where('quantity', 0)->count();

            return response()->json([
                'total_products' => $totalProducts,
                'total_value' => $totalValue,
                'low_stock' => $lowStockProducts,
                'out_of_stock' => $outOfStockProducts
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener estadísticas: ' . $e->getMessage()], 500);
        }
    }
}