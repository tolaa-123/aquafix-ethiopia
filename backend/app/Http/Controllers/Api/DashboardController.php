<?php
namespace App\\Http\\Controllers\\Api;
use App\\Http\\Controllers\\Controller;
use App\\Models\\User;
use Illuminate\\Http\\Request;
class DashboardController extends Controller {
 public function show(Request $r){$u=$r->user();return response()->json(['user'=>['id'=>$u->id,'name'=>$u->name,'role'=>$u->role],'workspace'=>match($u->role){'administrator'=>'Platform administration','supervisor'=>'Operations supervision','technician'=>'My repair assignments','supplier'=>'Spare-parts workspace',default=>'Community water services'}]);}
 public function users(){return response()->json(['users'=>User::query()->select('id','name','email','phone','role','is_active','created_at')->latest()->paginate(25)]);}
}
