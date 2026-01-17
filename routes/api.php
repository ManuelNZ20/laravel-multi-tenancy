<?php

use App\Http\Controllers\TestController;
// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group([
    'prefix' => '{company}'
], function () {
    Route::prefix('info')->group(function () {
        Route::get('/hello', [TestController::class, 'fetchHello']);
        Route::post('/create-tenant', [TestController::class, 'createTenant']);
    });
});


// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });
