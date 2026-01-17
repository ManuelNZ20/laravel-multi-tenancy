<?php

namespace App\Models;

use Exception;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Tenant
{

    // Función para ejecutar la consulta en la base de datos y crear una base de datos
    public function executeDatatable(string $tenant)
    {
        $_databaseName = "";
        try {
            $databaseName = $tenant;
            $_databaseName = $databaseName;

            // Verificar que la base de datos existe
            $exists = DB::select("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?", [$databaseName]);

            if (!empty($exists)) {
                return response()->json([
                    "message" => "La base de datos ya existe '$databaseName'"
                ]);
            }

            // Crear la base de datos
            DB::statement(DB::raw('CREATE DATABASE ' . $databaseName));

            // Configurar la conexión al nombre de la base de datos
            Config::set('database.connections.tenant.database', $databaseName);

            // Configurar la conexión por defecto para evitar perder la conexión
            DB::setDefaultConnection('tenant');

            // Purgar la conexión y reconectar
            DB::purge('tenant');

            // Hacer la reconexión
            DB::reconnect('tenant');

            // Crear las migraciones que están ubicados en la carpeta de restaurants
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/restaurants',
            ]);

            // Mandar al debug el output de la creación de la base de datos
            Log::debug(Artisan::output());

            // Artisan::call('db:seed', [
            //     '--database' => 'tenant',
            //     '--class' => 'Database\\Seeders\\Restaurants\\RestaurantSeeder',
            //     '--force' => true,
            // ]);

            // Log::debug el output del seeder
            Log::debug(Artisan::output());

            return response()->json([
                "message" => "Base de datos creada correctamente '$_databaseName'"
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            // Si la base de datos se creo
            if (!empty($_databaseName)) {
                // Configuración anterior
                DB::setDefaultConnection(config('database.default'));

                // Se intenta eliminar la base de datos
                DB::statement(DB::raw('DROP DATABASE ' . $_databaseName));
            }
            throw $th;
        } finally {
            // Restaurar la conexión predeterminada después de la operación
            DB::setDefaultConnection(config('database.default'));
            DB::rollBack();
        }
    }

    public static function useTenantConnection(): void
    {
        Config::set('database.default', 'tenant');
    }

    public static function getTenantDatabaseRequest(): string
    {
        try {
            $company = request()->route('company', 'null');
            if (!$company) throw new Exception('No se pudo obtener el tenant de la request');
            return trim($company);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public static function useConnectionDatabase(string $database): void
    {
        // Configuramos el nombre de la base de datos al conectar
        Config::set('database.connections.tenant.database', $database);
        // Purgamos y reconectamos la conexión
        DB::purge('tenant');
        DB::reconnect('tenant');

        // Se cambia la conexión por defecto y utilizamos la conexión tenant seleccionada
        Config::set('database.default', 'tenant');
    }
}
