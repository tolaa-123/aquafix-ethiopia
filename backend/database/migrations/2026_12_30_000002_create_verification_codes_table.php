<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{Schema::create('verification_codes',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->char('code_hash',64);$t->timestamp('expires_at')->index();$t->unsignedTinyInteger('attempts')->default(0);$t->timestamp('used_at')->nullable();$t->timestamps();});}
 public function down():void{Schema::dropIfExists('verification_codes');}
};
