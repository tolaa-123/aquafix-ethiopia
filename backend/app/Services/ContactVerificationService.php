<?php
namespace App\\Services;
use App\\Models\\User;
use App\\Models\\VerificationCode;
use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Support\\Facades\\Mail;
use RuntimeException;
class ContactVerificationService {
 public function send(User $user):void {
  $code=(string)random_int(100000,999999);
  VerificationCode::where('user_id',$user->id)->whereNull('used_at')->delete();
  VerificationCode::create(['user_id'=>$user->id,'code_hash'=>hash('sha256',$code),'expires_at'=>now()->addMinutes(10)]);
  $message="Your AquaFix verification code is {$code}. It expires in 10 minutes.";
  if($user->email){Mail::raw($message,fn($mail)=>$mail->to($user->email)->subject('Your AquaFix verification code'));return;}
  $url=config('services.sms.url');$token=config('services.sms.token');
  if(!$url||!$token)throw new RuntimeException('Phone verification is not configured. Configure an SMS gateway before enabling phone registration.');
  Http::timeout(15)->withToken($token)->post($url,['to'=>$user->phone,'message'=>$message,'sender'=>config('services.sms.sender')])->throw();
 }
}
