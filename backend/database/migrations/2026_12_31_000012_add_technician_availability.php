<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public $withinTransaction = false;
 public function up():void{if(!Schema::hasColumn('users','is_available'))Schema::table('users',function(Blueprint $t){$t->boolean('is_available')->default(true)->index();});}
 public function down():void{Schema::table('users',function(Blueprint $t){$t->dropIndex(['is_available']);$t->dropColumn('is_available');});}
};
