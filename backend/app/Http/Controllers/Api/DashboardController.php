<?php
namespace App\\Http\\Controllers\\Api;
use App\\Http\\Controllers\\Controller;
use App\\Models\\User;
use App\\Services\\ContactVerificationService;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Str;
class DashboardController extends Controller {
 public function show(Request $r){
  $u=$r->user();
  return response()->json(['user'=>['id'=>$u->id,'name'=>$u->name,'role'=>$u->role],'workspace'=>match($u->role){'administrator'=>'Platform administration','supervisor'=>'Operations supervision','technician'=>'My repair assignments','supplier'=>'Spare-parts workspace',default=>'Community water services'}]);
 }
 public function users(){
  return response()->json(['users'=>User::query()->select('id','name','email','phone','role','is_active','created_at')->latest()->paginate(25)]);
 }
 public function storeUser(Request $r,ContactVerificationService $verification){
  $d=$r->validate(['name'=>['required','string','max:120'],'email'=>['nullable','required_without:phone','email','max:190','unique:users,email'],'phone'=>['nullable','required_without:email','string','max:25','unique:users,phone'],'role'=>['required','in:administrator,supervisor,technician,supplier,community']]);
  if(in_array($d['role'],['administrator','supervisor'],true)&&empty($d['email']))return response()->json(['message'=>'Administrator and supervisor invitations require an email address for secure password setup.'],422);
  if(empty($d['email'])===empty($d['phone']))return response()->json(['message'=>'Provide exactly one email or phone number.'],422);
  $u=User::create(['name'=>$d['name'],'email'=>$d['email']??null,'phone'=>$d['phone']??null,'password'=>Str::random(48),'must_set_password'=>true,'role'=>$d['role'],'is_active'=>false]);
  try{$verification->send($u);}catch(\\Throwable $e){$u->delete();throw $e;}
  return response()->json(['message'=>'User invitation created. The user must verify their contact and complete account activation.','user'=>['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'phone'=>$u->phone,'role'=>$u->role]],201);
 }
}
