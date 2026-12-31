<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasTable('water_points'))Schema::create('water_points',function(Blueprint $t){$t->id();$t->string('public_id',24)->unique();$t->string('name',160);$t->string('region',100);$t->string('zone',100)->nullable();$t->string('woreda',100);$t->string('kebele',100)->nullable();$t->string('scheme_type',60);$t->decimal('latitude',10,7)->nullable();$t->decimal('longitude',10,7)->nullable();$t->string('status',30)->default('active')->index();$t->foreignId('created_by')->constrained('users');$t->timestamps();$t->index(['region','woreda']);});}
 public function down():void{Schema::dropIfExists('water_points');}
};
