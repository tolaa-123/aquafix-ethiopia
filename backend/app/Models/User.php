<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable {
 use HasApiTokens,HasFactory,Notifiable;
 protected $fillable=['name','email','phone','password','role','organization_id','is_active','email_verified_at','phone_verified_at','must_set_password'];
 protected $hidden=['password','remember_token'];
 protected function casts():array{return ['email_verified_at'=>'datetime','phone_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean','must_set_password'=>'boolean','is_available'=>'boolean'];}
 public function organization(){return $this->belongsTo(Organization::class);}
 public function assignedReports(){return $this->hasMany(BreakdownReport::class,'assigned_to');}
 public function hasVerifiedContact():bool{return $this->email?$this->email_verified_at!==null:$this->phone_verified_at!==null;}
}
