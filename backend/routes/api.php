<?php
use Illuminate\\Support\\Facades\\Route;
use App\\Http\\Controllers\\Api\\AuthController;
use App\\Http\\Controllers\\Api\\DashboardController;
Route::prefix('v1')->group(function(){
 Route::prefix('auth')->group(function(){
  Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1');
  Route::post('/login',[AuthController::class,'login'])->middleware('throttle:10,1');
  Route::post('/verify',[AuthController::class,'verify'])->middleware('throttle:5,1');
  Route::post('/resend-verification',[AuthController::class,'resend'])->middleware('throttle:3,1');
  Route::post('/forgot-password',[AuthController::class,'forgotPassword'])->middleware('throttle:5,1');
  Route::post('/reset-password',[AuthController::class,'resetPassword'])->middleware('throttle:5,1');
  Route::middleware('auth:sanctum')->group(function(){Route::get('/me',[AuthController::class,'me']);Route::post('/logout',[AuthController::class,'logout']);});
 });
 Route::middleware('auth:sanctum')->get('/dashboard',[DashboardController::class,'show']);
 Route::middleware(['auth:sanctum','role:administrator'])->group(function(){Route::get('/admin/users',[DashboardController::class,'users']);Route::post('/admin/users',[DashboardController::class,'storeUser']);});
});
