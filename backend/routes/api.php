<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\WaterPointController;
use App\Http\Controllers\Api\BreakdownReportController;
use App\Http\Controllers\Api\SparePartController;
use App\Http\Controllers\Api\PartsRequestController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\BootstrapAdministratorController;
Route::prefix('v1')->group(function(){
 Route::post('/internal/bootstrap-administrator',[BootstrapAdministratorController::class,'store'])->middleware('throttle:3,1');
 Route::get('/health/database',function(){try{$schema=DB::selectOne("select current_schema() as schema_name, to_regclass('migrations') as migrations_table, to_regclass('users') as users_table, to_regclass('users_email_unique') as email_unique_index");$columns=DB::select("select column_name from information_schema.columns where table_schema=current_schema() and table_name='users' order by ordinal_position");$applied=Schema::hasTable('migrations')?DB::table('migrations')->orderBy('id')->pluck('migration')->all():[];return response()->json(['status'=>'ok','database'=>'connected','schema'=>$schema->schema_name,'migrations_table'=>$schema->migrations_table,'users_table'=>$schema->users_table,'email_unique_index'=>$schema->email_unique_index,'users_columns'=>array_map(fn($column)=>$column->column_name,$columns),'applied_migrations'=>$applied]);}catch(\Throwable $exception){report($exception);return response()->json(['status'=>'error','database'=>'unavailable'],503);}});
 Route::prefix('auth')->group(function(){
  Route::post('/register',[AuthController::class,'register'])->middleware('throttle:5,1');
  Route::post('/login',[AuthController::class,'login'])->middleware('throttle:10,1');
  Route::post('/verify',[AuthController::class,'verify'])->middleware('throttle:5,1');
  Route::post('/resend-verification',[AuthController::class,'resend'])->middleware('throttle:3,1');
  Route::post('/forgot-password',[AuthController::class,'forgotPassword'])->middleware('throttle:5,1');
  Route::post('/reset-password',[AuthController::class,'resetPassword'])->middleware('throttle:5,1');
  Route::middleware('auth:sanctum')->group(function(){
   Route::get('/me',[AuthController::class,'me']);
   Route::post('/logout',[AuthController::class,'logout']);
  });
 });
 Route::middleware('auth:sanctum')->group(function(){
  Route::get('/dashboard',[DashboardController::class,'show']);
  Route::get('/profile',[DashboardController::class,'profile']);
  Route::patch('/profile',[DashboardController::class,'updateProfile']);
  Route::get('/water-points',[WaterPointController::class,'index']);
  Route::post('/water-points',[WaterPointController::class,'store']);
  Route::get('/water-points/{waterPoint}',[WaterPointController::class,'show']);
  Route::get('/breakdown-reports',[BreakdownReportController::class,'index']);
  Route::post('/breakdown-reports',[BreakdownReportController::class,'store']);
  Route::get('/breakdown-reports/{breakdownReport}',[BreakdownReportController::class,'show']);
  Route::patch('/breakdown-reports/{breakdownReport}',[BreakdownReportController::class,'update']);
  Route::get('/spare-parts',[SparePartController::class,'index']);
  Route::post('/spare-parts',[SparePartController::class,'store']);
  Route::patch('/spare-parts/{sparePart}',[SparePartController::class,'update']);
  Route::get('/parts-requests',[PartsRequestController::class,'index']);
  Route::post('/parts-requests',[PartsRequestController::class,'store']);
  Route::patch('/parts-requests/{partsRequest}',[PartsRequestController::class,'update']);
 });
 Route::middleware(['auth:sanctum','role:technician'])->group(function(){
  Route::get('/technician/availability',[DashboardController::class,'availability']);
  Route::put('/technician/availability',[DashboardController::class,'updateAvailability']);
 });
 Route::middleware(['auth:sanctum','role:administrator,supervisor'])->group(function(){
  Route::get('/team/directory',[DashboardController::class,'teamDirectory']);
 });
 Route::middleware(['auth:sanctum','role:administrator'])->group(function(){
  Route::get('/admin/overview',[DashboardController::class,'adminOverview']);
  Route::get('/admin/reports',[DashboardController::class,'adminReports']);
  Route::get('/admin/users',[DashboardController::class,'users']);
  Route::post('/admin/users',[DashboardController::class,'storeUser']);
  Route::patch('/admin/users/{user}',[DashboardController::class,'updateUser']);
  Route::get('/admin/organizations',[OrganizationController::class,'index']);
  Route::post('/admin/organizations',[OrganizationController::class,'store']);
  Route::patch('/admin/organizations/{organization}',[OrganizationController::class,'update']);
 });
});
