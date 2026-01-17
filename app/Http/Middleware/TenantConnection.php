<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantConnection
{
    public static $tenantDB;
    public function handle(Request $request, Closure $next)
    {
        try {
            $tenant = $request->route('company');

            if (!$tenant) {
                return response()->json([
                    "statusCode" => 400,
                    "message" => "El cliente es obligatorio",
                ], 400);
            }
            if ($tenant == 'services') {
                self::$tenantDB = config('database.connections.mysql.database');
            } else {
                // Nombre de la base de datos de la empresa
                self::$tenantDB =  $tenant;
            }

            $databaseExists = DB::select('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [self::$tenantDB]);
            if (empty($databaseExists)) {
                throw new \Exception("La base de datos del cliente no existe");
            }

            // Configurar conexión
            Config::set('database.connections.tenant.database', self::$tenantDB);

            // Purgar y reconectar la conexión
            DB::purge('tenant');
            DB::reconnect('tenant');

            // Registrar el tenant en el contenedor
            app()->singleton('tenant', function () {
                return self::$tenantDB;
            });
            return $next($request);
        } catch (\Throwable $th) {
            logger('Error en el provider TenantConnection: ' . $th->getMessage());
            return response()->json([
                "statusCode" => 400,
                "message" => "Error en la conexión al local del cliente",
            ], 400);
        }
    }
}
