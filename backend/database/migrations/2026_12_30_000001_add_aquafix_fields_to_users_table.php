<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('users',function(Blueprint $t){$t->string('phone',25)->nullable();$t->unique('phone','aquafix_users_phone_unique');$t->string('role',30)->default('community')->index();$t->boolean('is_active')->default(false)->index();$t->timestamp('phone_verified_at')->nullable();});}
 public function down():void{Schema::table('users',function(Blueprint $t){$t->dropUnique('aquafix_users_phone_unique');$t->dropIndex(['role']);$t->dropIndex(['is_active']);$t->dropColumn(['phone','role','is_active','phone_verified_at']);});}
};
