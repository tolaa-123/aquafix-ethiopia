<?php
namespace App\\Console\\Commands;
use App\\Models\\User;
use Illuminate\\Console\\Command;
use Illuminate\\Support\\Facades\\Hash;
class CreateAdministrator extends Command {
 protected $signature='aqua:make-admin {name} {email}';
 protected $description='Create or promote the initial AquaFix administrator account.';
 public function handle():int {
  $name=$this->argument('name');$email=$this->argument('email');
  if(User::where('email',$email)->exists()){$this->error('An account with this email already exists.');return self::FAILURE;}
  $password=$this->secret('Choose a strong administrator password (min 10 characters)');
  if(!$password||strlen($password)<10||!preg_match('/[A-Za-z]/',$password)||!preg_match('/[0-9]/',$password)){$this->error('Password must be at least 10 characters and include letters and numbers.');return self::FAILURE;}
  User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make($password),'role'=>'administrator','is_active'=>true,'email_verified_at'=>now()]);
  $this->info('Administrator account created. Sign in through the AquaFix website.');
  return self::SUCCESS;
 }
}
