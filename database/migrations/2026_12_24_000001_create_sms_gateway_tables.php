<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_incoming', function (Blueprint $table): void {
            $table->id();
            $table->char('dedupe_hash', 64)->unique();
            $table->string('modem_id', 16)->default('1-1');
            $table->string('teltonika_id', 16)->nullable();
            $table->string('sender', 32)->index();
            $table->text('body');
            $table->string('device_date_raw', 64)->nullable();
            $table->timestamp('received_at')->nullable()->index();
            $table->json('raw_json')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_outgoing', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('client_app', 64)->index();
            $table->string('recipient', 32)->index();
            $table->text('body');
            $table->string('encoding', 10)->default('gsm7');
            $table->unsignedTinyInteger('segments')->default(1);
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_webhooks', function (Blueprint $table): void {
            $table->id();
            $table->string('client_app', 64)->index();
            $table->string('url', 500);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_webhooks');
        Schema::dropIfExists('sms_outgoing');
        Schema::dropIfExists('sms_incoming');
    }
};
