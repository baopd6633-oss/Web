<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sign_evidences', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('document_id')->unique(); // mỗi hồ sơ đúng 1 bộ chứng cứ
            $t->string('final_status', 20);
            $t->longText('payload');
            $t->char('payload_sha256', 64);
            $t->string('result_path')->nullable();
            $t->char('result_sha256', 64)->nullable();
            $t->string('documents_sync', 20)->default('pending');
            $t->timestamp('created_at');
        });

        Schema::create('sign_status_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('document_id')->index();
            $t->string('event_key', 100);
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->unsignedBigInteger('actor_id')->nullable(); // null = hệ thống
            $t->text('reason')->nullable();
            $t->timestamp('created_at');
            $t->unique(['document_id', 'event_key'], 'sign_history_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_status_histories');
        Schema::dropIfExists('sign_evidences');
    }
};
