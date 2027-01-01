<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\ContactVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
 public function register(Request $request,ContactVerificationService $verification){
  if ($request->filled('phone')) {
   $request->merge(['phone' => $this->normalizeRegistrationPhone((string) $request->input('phone'))]);
  }
  $d=$request->validate(['name'=>['required','string','max:120'],'email'=>['nullable','required_without:phone','email','max:190','unique:users,email'],'phone'=>['nullable','required_without:email','string','regex:/^\+251[79]\d{8}$/','unique:users,phone'],'password'=>['required',PasswordRule::min(10)->letters()->numbers(),'confirmed'],]);
  if(empty($d['email'])===empty($d['phone']))throw ValidationException::withMessages(['contact'=>'Provide exactly one email or phone number.']);
  $user=User::create(['name'=>$d['name'],'email'=>$d['email']??null,'phone'=>$d['phone']??null,'password'=>$d['password'] ,'role'=>'community','is_active'=>false]);
  try {
   $verification->send($user);
  } catch (\Throwable $e) {
   try { $user->delete(); } catch (\Throwable $cleanupError) {
    Log::error('AquaFix failed to clean up an unverified account after contact delivery failed.', ['user_id' => $user->id, 'exception' => get_class($cleanupError)]);
   }
   Log::warning('AquaFix contact verification delivery failed.', [
    'user_id' => $user->id,
    'channel' => $user->email ? 'email' : 'sms',
    'exception' => get_class($e),
    'reason' => mb_substr($e->getMessage(), 0, 300),
   ]);
   return response()->json([
    'message' => $user->email
     ? 'We could not send the verification email. Please try again later.'
     : 'We could not send the SMS verification code. Check your phone number and AfroMessage sender configuration, then try again.',
   ], 503);
  }
  return response()->json(['message'=>'Account created. Enter the verification code sent to your contact method.','verification_required'=>true],201);
 }
 public function verify(Request $request){
  $d=$request->validate(['identity'=>['required','string'],'code'=>['required','digits:6']]);
  $identity=$this->normalizeIdentity($d['identity']);
  $user=User::where('email',$identity)->orWhere('phone',$identity)->first();
  if (!$user) throw ValidationException::withMessages(['identity'=>'No pending account was found for this email address or phone number. Please register again using the same contact method.']);
  $v=VerificationCode::where('user_id',$user->id)->whereNull('used_at')->latest()->first();
  if(!$v||$v->expires_at->isPast()||$v->attempts>=5||!hash_equals($v->code_hash,hash('sha256',$d['code']))){if($v)$v->increment('attempts');throw ValidationException::withMessages(['code'=>'Verification code is invalid or expired.']);}
  // Keep account activation independent from the verification-code write. This avoids
  // leaving the PostgreSQL pooled connection in an aborted transaction if either
  // statement encounters a schema/constraint issue, and allows the user to retry.
  $user->forceFill($user->email?['email_verified_at'=>now(),'is_active'=>true]:['phone_verified_at'=>now(),'is_active'=>true])->save();
  $v->forceFill(['used_at'=>now()])->save();
  if($user->must_set_password && $user->email){$token=Password::createToken($user);$url=rtrim(env('FRONTEND_URL',''),'/').'/reset-password?token='.urlencode($token).'&email='.urlencode($user->email);Mail::raw("Your AquaFix account invitation is verified. Set your password using this link: {$url}",fn($mail)=>$mail->to($user->email)->subject('Complete your AquaFix account setup'));}
  return response()->json(['message'=>$user->must_set_password?'Contact verified. Check your email for a secure link to set your password.':'Contact verified. You can now sign in.']);
 }
 public function resend(Request $request,ContactVerificationService $verification){
  $d=$request->validate(['identity'=>['required','string']]);$identity=$this->normalizeIdentity($d['identity']);$user=User::where('email',$identity)->orWhere('phone',$identity)->first();
  if($user&&!$user->hasVerifiedContact())$verification->send($user);
  return response()->json(['message'=>'If an unverified account exists, a new code has been sent.']);
 }
 public function login(Request $request){
  $d=$request->validate(['identity'=>['required','string'],'password'=>['required','string']]);$identity=$this->normalizeIdentity($d['identity']);$field=filter_var($identity,FILTER_VALIDATE_EMAIL)?'email':'phone';
  $u=User::query()->where($field,$identity)->first();
  if(!$u || !$u->is_active || !$u->hasVerifiedContact() || !Hash::check($d['password'],$u->password))throw ValidationException::withMessages(['identity'=>'Credentials are invalid or account is not verified.']);
  $token=$u->createToken('aquafix-web')->plainTextToken;
  return response()->json(['token'=>$token,'user'=>$this->safeUser($u),'redirect'=>match($u->role){'administrator'=>'/dashboard/admin','supervisor'=>'/dashboard/supervisor','technician'=>'/dashboard/technician','supplier'=>'/dashboard/supplier',default=>'/dashboard/community'}]);
 }
 public function me(Request $r){return response()->json(['user'=>$this->safeUser($r->user())]);}
 public function logout(Request $r){$r->user()->currentAccessToken()?->delete();return response()->json(['message'=>'Signed out.']);}
 public function forgotPassword(Request $r){
  $d=$r->validate(['identity'=>['required','string']]);
  $identity=$this->normalizeIdentity($d['identity']);
  $u=User::where('email',$identity)->orWhere('phone',$identity)->first();
  if($u?->email){
   $token=Password::createToken($u);
   $url=rtrim(config('app.frontend_url',env('FRONTEND_URL','')),'/').'/reset-password?token='.urlencode($token).'&email='.urlencode($u->email);
   Mail::raw("Use this secure link to reset your AquaFix password: {$url}\n\nIf you did not request this, ignore this message. The link expires according to the password reset policy.",fn($mail)=>$mail->to($u->email)->subject('Reset your AquaFix password'));
  }
  return response()->json(['message'=>'If an eligible account exists, password recovery instructions will be sent to its registered email. Phone recovery requires an SMS recovery integration.']);
 }
 public function resetPassword(Request $r){
  $d=$r->validate(['email'=>['required','email'],'token'=>['required'],'password'=>['required',PasswordRule::min(10)->letters()->numbers(),'confirmed']]);
  $status=Password::reset($d,function($user,$password){$user->forceFill(['password'=>$password,'remember_token'=>Str::random(60),'must_set_password'=>false])->save();$user->tokens()->delete();});
  if($status!==Password::PASSWORD_RESET)throw ValidationException::withMessages(['email'=>[__($status)]]);
  return response()->json(['message'=>'Password reset successfully.']);
 }
 private function normalizeIdentity(string $identity): string {
  $identity=trim($identity);
  if (filter_var($identity,FILTER_VALIDATE_EMAIL)) return mb_strtolower($identity);
  return $this->normalizeRegistrationPhone($identity);
 }
 private function normalizeRegistrationPhone(string $phone): string {
  $digits = preg_replace('/\D+/', '', $phone);
  if (str_starts_with($digits, '0') && strlen($digits) === 10) {
   $digits = '251' . substr($digits, 1);
  } elseif (strlen($digits) === 9 && preg_match('/^[79]/', $digits)) {
   $digits = '251' . $digits;
  }
  if (! preg_match('/^251[79]\d{8}$/', $digits)) {
   throw ValidationException::withMessages(['phone' => 'Enter a valid Ethiopian mobile number, for example 0912345678 or +251912345678.']);
  }
  return '+' . $digits;
 }
 private function safeUser(User $u):array{return ['id'=>$u->id,'name'=>$u->name,'email'=>$u->email,'phone'=>$u->phone,'role'=>$u->role];}
}
