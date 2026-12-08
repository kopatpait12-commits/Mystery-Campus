<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('mc_missions', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('title'); $table->string('zone'); $table->string('icon',16); $table->text('description');
        });
        Schema::create('mc_progress', function (Blueprint $table) {
            $table->id(); $table->char('session_hash',64); $table->unsignedInteger('mission_id'); $table->timestamps();
            $table->unique(['session_hash','mission_id']);
            $table->foreign('mission_id')->references('id')->on('mc_missions')->cascadeOnDelete();
        });
        Schema::create('mc_feedback', function (Blueprint $table) {
            $table->id(); $table->string('name',100); $table->text('message'); $table->timestamps();
        });
        DB::table('mc_missions')->insert([
            ['id'=>1,'title'=>'Gerbang Misterius','zone'=>'01 / GERBANG','icon'=>'◈','description'=>'Mulai investigasi dan temukan petunjuk pertama di gerbang kampus.'],
            ['id'=>2,'title'=>'Lorong Rahasia','zone'=>'02 / LORONG','icon'=>'⌘','description'=>'Telusuri lorong dan cari jejak yang tersembunyi.'],
            ['id'=>3,'title'=>'Perpustakaan Tua','zone'=>'03 / ARSIP','icon'=>'▤','description'=>'Ungkap rahasia di balik arsip kampus.'],
            ['id'=>4,'title'=>'Misteri Terakhir','zone'=>'04 / FINAL','icon'=>'✧','description'=>'Satukan petunjuk untuk menyelesaikan misteri.'],
        ]);
    }
    public function down(): void {
        Schema::dropIfExists('mc_feedback'); Schema::dropIfExists('mc_progress'); Schema::dropIfExists('mc_missions');
    }
};
