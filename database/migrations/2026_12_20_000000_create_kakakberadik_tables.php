<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('nickname', 40)->unique();
            $table->string('full_name');
            $table->string('password');
            $table->string('photo_path')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('member_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('value', 300);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption', 280)->nullable();
            $table->timestampsTz();
        });
        Schema::create('graduates', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('display_name');
            $table->string('degree')->default('S.Kom');
            $table->string('answer_hash');
            $table->string('theme');
            $table->string('flower_image');
            $table->string('video_url')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });
        if (DB::getDriverName() === 'pgsql') {
            foreach (['members', 'member_facts', 'posts', 'graduates', 'cache', 'cache_locks'] as $table) {
                DB::statement("ALTER TABLE $table ENABLE ROW LEVEL SECURITY");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('graduates');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('member_facts');
        Schema::dropIfExists('members');
    }
};
