<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Hash;

class DatabaseController extends Controller
{
    public function exportDatabase()
    {
        try {
            $dbHost = env('DB_HOST', 'localhost');
            $dbName = env('DB_DATABASE', 'api');
            $dbUser = env('DB_USERNAME', 'root');
            $dbPass = env('DB_PASSWORD', '');

            // Usar mysqldump del sistema en lugar de ruta fija
            $mysqldumpPath = $this->findMysqldumpPath();
            
            if (!$mysqldumpPath) {
                return response()->json(['error' => 'No se pudo encontrar mysqldump en el sistema'], 500);
            }

            $fileName = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $tempPath = sys_get_temp_dir() . '/' . $fileName;

            $command = sprintf(
                '"%s" --user=%s --password=%s --host=%s %s --result-file="%s"',
                $mysqldumpPath,
                escapeshellarg($dbUser),
                escapeshellarg($dbPass),
                escapeshellarg($dbHost),
                escapeshellarg($dbName),
                $tempPath
            );

            $output = null;
            $returnVar = null;
            exec($command, $output, $returnVar);

            if ($returnVar !== 0 || !file_exists($tempPath)) {
                \Log::error('Backup failed', ['returnVar' => $returnVar, 'output' => $output]);
                return response()->json(['error' => 'Error al crear el backup'], 500);
            }

            // Descargar el archivo
            $headers = [
                'Content-Type' => 'application/sql',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ];

            return Response::download($tempPath, $fileName, $headers)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            \Log::error('Export error: ' . $e->getMessage());
            return response()->json(['error' => 'Error al exportar la base de datos: ' . $e->getMessage()], 500);
        }
    }

    private function findMysqldumpPath()
    {
        // Rutas comunes de mysqldump
        $possiblePaths = [
            'mysqldump', // En PATH
            '/usr/bin/mysqldump', // Linux
            '/usr/local/mysql/bin/mysqldump', // Mac
            'C:\\xampp\\mysql\\bin\\mysqldump.exe', // XAMPP Windows
            'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\mysqldump.exe', // WAMP
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe', // MySQL Windows
            'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysqldump.exe', // MySQL Windows
        ];

        foreach ($possiblePaths as $path) {
            if ($this->isExecutable($path)) {
                return $path;
            }
        }

        return null;
    }

    private function isExecutable($path)
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $command = "where \"$path\" 2>nul";
        } else {
            // Linux/Mac
            $command = "which \"$path\" 2>/dev/null";
        }

        exec($command, $output, $returnVar);
        return $returnVar === 0;
    }

    public function importDatabase(Request $request)
    {
        try {
            $request->validate([
                'sql_file' => 'required|file|mimes:sql,txt|max:10240' // 10MB max
            ]);

            $dbHost = env('DB_HOST', 'localhost');
            $dbName = env('DB_DATABASE', 'api');
            $dbUser = env('DB_USERNAME', 'root');
            $dbPass = env('DB_PASSWORD', '');

            $mysqlPath = $this->findMysqlPath();
            
            if (!$mysqlPath) {
                return response()->json(['error' => 'No se pudo encontrar mysql en el sistema'], 500);
            }

            $sqlFile = $request->file('sql_file');
            $tempPath = $sqlFile->getRealPath();

            $command = sprintf(
                '"%s" --user=%s --password=%s --host=%s %s < "%s"',
                $mysqlPath,
                escapeshellarg($dbUser),
                escapeshellarg($dbPass),
                escapeshellarg($dbHost),
                escapeshellarg($dbName),
                $tempPath
            );

            $output = null;
            $returnVar = null;
            exec($command, $output, $returnVar);

            if ($returnVar !== 0) {
                \Log::error('Import failed', ['returnVar' => $returnVar, 'output' => $output]);
                return response()->json(['error' => 'Error al importar la base de datos'], 500);
            }

            return response()->json([
                'message' => 'Base de datos importada exitosamente. La sesión se cerrará automáticamente.',
                'logout_required' => true
            ]);

        } catch (\Exception $e) {
            \Log::error('Import error: ' . $e->getMessage());
            return response()->json(['error' => 'Error al importar la base de datos: ' . $e->getMessage()], 500);
        }
    }

    private function findMysqlPath()
    {
        // Rutas comunes de mysql
        $possiblePaths = [
            'mysql', // En PATH
            '/usr/bin/mysql', // Linux
            '/usr/local/mysql/bin/mysql', // Mac
            'C:\\xampp\\mysql\\bin\\mysql.exe', // XAMPP Windows
            'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\mysql.exe', // WAMP
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe', // MySQL Windows
            'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysql.exe', // MySQL Windows
        ];

        foreach ($possiblePaths as $path) {
            if ($this->isExecutable($path)) {
                return $path;
            }
        }

        return null;
    }

    public function resetDatabase(Request $request)
    {
        try {
            \Log::info('Iniciando reset de base de datos...');

            // Obtener todas las tablas
            $tables = DB::select('SHOW TABLES');
            
            // Desactivar claves foráneas
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            foreach ($tables as $table) {
                // Manejar diferentes formas en que se devuelven los nombres de tabla
                $tableArray = (array)$table;
                $tableName = reset($tableArray);
                
                // Excluir migrations
                if ($tableName !== 'migrations') {
                    DB::table($tableName)->truncate();
                    \Log::info("Tabla truncada: {$tableName}");
                }
            }

            // Reactivar claves foráneas
            DB::statement('SET FOREIGN_KEY_CHECKS=1');

            \Log::info('Todas las tablas truncadas, creando usuario admin...');

            // Crear usuario admin directamente en el controlador
            $this->createAdminUser();

            \Log::info('Reset de base de datos completado exitosamente');

            return response()->json([
                'message' => 'Base de datos restablecida exitosamente. Usuario admin creado: admin@gmail.com / admin123',
                'logout_required' => true
            ]);

        } catch (\Exception $e) {
            \Log::error('Reset database error: ' . $e->getMessage());
            \Log::error('File: ' . $e->getFile());
            \Log::error('Line: ' . $e->getLine());
            \Log::error('Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'error' => 'Error al restablecer la base de datos: ' . $e->getMessage()
            ], 500);
        }
    }

    private function createAdminUser()
    {
        try {
            $adminPassword = 'admin123';
            
            // Verificar si el usuario ya existe
            $existingUser = DB::table('users')->where('email', 'admin@gmail.com')->first();
            
            if ($existingUser) {
                \Log::info('Usuario admin ya existe, actualizando contraseña...');
                // Actualizar contraseña
                DB::table('users')
                    ->where('email', 'admin@gmail.com')
                    ->update([
                        'password' => Hash::make($adminPassword),
                        'updated_at' => now()
                    ]);
            } else {
                \Log::info('Creando nuevo usuario admin...');
                // Crear nuevo usuario
                DB::table('users')->insert([
                    'name' => 'Admin',
                    'email' => 'admin@gmail.com',
                    'email_verified_at' => now(),
                    'password' => Hash::make($adminPassword), 
                    'role' => 0,
                    'remember_token' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            \Log::info("✅ Usuario admin creado/actualizado: admin@gmail.com / {$adminPassword}");
            
        } catch (\Exception $e) {
            \Log::error('Error creando usuario admin: ' . $e->getMessage());
            throw new \Exception('No se pudo crear el usuario admin: ' . $e->getMessage());
        }
    }

    // Mantener el método runSeeders por si acaso, pero no se usará
    private function runSeeders()
    {
        try {
            \Log::info('Intentando ejecutar seeders...');
            
            // Primero intentar crear el usuario directamente
            $this->createAdminUser();
            
            // Luego intentar ejecutar otros seeders si existen
            try {
                Artisan::call('db:seed', ['--force' => true]);
                \Log::info('DatabaseSeeder ejecutado correctamente');
            } catch (\Exception $e) {
                \Log::warning('No se pudo ejecutar DatabaseSeeder: ' . $e->getMessage());
            }
            
        } catch (\Exception $e) {
            \Log::error('Error en runSeeders: ' . $e->getMessage());
            // No lanzar excepción aquí, ya que el usuario admin ya fue creado
        }
    }
}