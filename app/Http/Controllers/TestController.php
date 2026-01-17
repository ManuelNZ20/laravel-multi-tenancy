<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    //
    function fetchHello()
    {
        return response()->json([
            'message' => "Hello from company",
        ], 200);
    }

    // crear tenant
    public function createTenant(Request $request)
    {
        try {

            $data = $request->validate([
                'name_tenant' => 'string'
            ]);

            DB::beginTransaction(); // esto sirve para iniciar una transaccion

            $tenant = new Tenant();
            $tenant->executeDatatable($data['name_tenant']);

            // Nos contectamos a la base de datos del tenant
            Tenant::useConnectionDatabase($data['name_tenant']);

            DB::commit(); // confirma la transaccion
            return response()->json([
                'message' => "Tenant created successfully",
            ], 201);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
