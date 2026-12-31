<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasTable('organizations'))Schema::create('organizations',function(Blueprint $t){$t->id();$t->string('name',160);$t->string('type',40)->index();$t->string('region',100)->nullable();$t->string('zone',100)->nullable();$t->string('woreda',100)->nullable();$t->string('contact_name',120)->nullable();$t->string('email',190)->nullable();$t->string('phone',25)->nullable();$t->boolean('is_active')->default(true)->index();$t->foreignId('created_by')->constrained('users');$t->timestamps();$t->index(['region','woreda']);});}
 public function down():void{Schema::dropIfExists('organizations');}
};
