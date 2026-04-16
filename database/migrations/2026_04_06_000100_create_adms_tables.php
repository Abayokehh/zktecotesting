<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iclock_terminal', function (Blueprint $table): void {
            $table->id();
            $table->string('sn')->unique();
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->string('alias')->default('Auto add');
            $table->string('ip_address')->nullable();
            $table->string('fw_ver')->nullable();
            $table->string('push_ver')->nullable();
            $table->unsignedTinyInteger('state')->default(1);
            $table->integer('terminal_tz')->default(7);
            $table->timestamp('last_activity')->nullable();
            $table->timestamp('last_user_sync_at')->nullable();
            $table->unsignedInteger('user_count')->default(0);
            $table->unsignedInteger('fp_count')->default(0);
            $table->unsignedInteger('face_count')->default(0);
            $table->unsignedInteger('palm_count')->default(0);
            $table->unsignedInteger('transaction_count')->default(0);
            $table->string('push_time')->nullable();
            $table->string('transfer_time')->default('00:00;23:59');
            $table->unsignedInteger('transfer_interval')->default(1);
            $table->unsignedInteger('heartbeat')->default(30);
            $table->unsignedTinyInteger('realtime')->default(1);
            $table->unsignedInteger('request_delay')->default(1);
            $table->boolean('is_attendance')->default(true);
            $table->unsignedBigInteger('stamp')->default(0);
            $table->unsignedBigInteger('op_stamp')->default(0);
            $table->unsignedBigInteger('photo_stamp')->default(0);
            $table->timestamps();
        });

        Schema::create('iclock_transaction', function (Blueprint $table): void {
            $table->id();
            $table->string('emp_code');
            $table->string('punch_time');
            $table->string('punch_state')->default('0');
            $table->unsignedTinyInteger('verify_type')->default(0);
            $table->string('work_code')->default('');
            $table->string('reserved')->default('');
            $table->string('terminal_sn');
            $table->string('terminal_alias')->nullable();
            $table->decimal('temperature', 5, 2)->default(0);
            $table->string('gps_location')->default('');
            $table->timestamp('upload_time')->useCurrent();
            $table->string('area_alias')->nullable();
            $table->text('raw_data')->nullable();
            $table->timestamps();
            $table->index('emp_code');
            $table->index('punch_time');
            $table->index('terminal_sn');
        });

        Schema::create('iclock_operationlog', function (Blueprint $table): void {
            $table->id();
            $table->string('terminal_sn');
            $table->string('operation');
            $table->string('operation_name')->nullable();
            $table->string('admin')->default('');
            $table->string('log_time')->nullable();
            $table->string('object')->default('');
            $table->string('param_1')->default('');
            $table->string('param_2')->default('');
            $table->string('param_3')->default('');
            $table->text('raw_data')->nullable();
            $table->timestamps();
            $table->index('terminal_sn');
        });

        Schema::create('iclock_user', function (Blueprint $table): void {
            $table->id();
            $table->string('pin');
            $table->string('name')->default('');
            $table->string('password')->default('');
            $table->string('card')->default('');
            $table->string('group_id')->default('1');
            $table->string('tz')->default('');
            $table->string('privileges')->default('0');
            $table->string('verify')->default('');
            $table->string('vice_card')->default('');
            $table->string('terminal_sn');
            $table->text('raw_data')->nullable();
            $table->string('biometric_photo_path')->nullable();
            $table->timestamp('face_sent_at')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamp('profile_photo_sent_at')->nullable();
            $table->timestamp('last_pulled_at')->nullable();
            $table->timestamps();
            $table->unique(['pin', 'terminal_sn']);
        });

        Schema::create('iclock_fingerprint', function (Blueprint $table): void {
            $table->id();
            $table->string('pin');
            $table->string('fid');
            $table->longText('tmp')->nullable();
            $table->string('terminal_sn');
            $table->text('raw_data')->nullable();
            $table->timestamps();
            $table->unique(['pin', 'fid', 'terminal_sn']);
        });

        Schema::create('iclock_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('pin');
            $table->unsignedInteger('no')->default(0);
            $table->unsignedInteger('index')->default(0);
            $table->unsignedTinyInteger('valid')->default(1);
            $table->unsignedTinyInteger('duress')->default(0);
            $table->unsignedTinyInteger('type')->default(9);
            $table->unsignedInteger('major_ver')->default(0);
            $table->unsignedInteger('minor_ver')->default(0);
            $table->unsignedInteger('format')->default(0);
            $table->longText('tmp');
            $table->string('terminal_sn');
            $table->text('raw_data')->nullable();
            $table->timestamps();
            $table->unique(['pin', 'no', 'type', 'terminal_sn']);
            $table->index('terminal_sn');
            $table->index('pin');
        });

        Schema::create('iclock_terminal_command', function (Blueprint $table): void {
            $table->id();
            $table->string('terminal_sn');
            $table->text('command');
            $table->string('status')->default('pending');
            $table->text('return_value')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            $table->index(['terminal_sn', 'status']);
        });

        Schema::create('adms_raw_request_log', function (Blueprint $table): void {
            $table->id();
            $table->string('device_sn')->nullable();
            $table->string('device_ip')->nullable();
            $table->string('http_method', 10);
            $table->string('endpoint');
            $table->text('query_string')->nullable();
            $table->longText('headers')->nullable();
            $table->longText('body')->nullable();
            $table->unsignedInteger('body_size')->default(0);
            $table->string('table_type')->nullable();
            $table->unsignedInteger('parsed_records')->default(0);
            $table->string('push_ver')->nullable();
            $table->text('response_sent')->nullable();
            $table->unsignedInteger('processing_ms')->default(0);
            $table->timestamps();
            $table->index('device_sn');
            $table->index('created_at');
            $table->index('table_type');
            $table->index('endpoint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adms_raw_request_log');
        Schema::dropIfExists('iclock_terminal_command');
        Schema::dropIfExists('iclock_biodata');
        Schema::dropIfExists('iclock_fingerprint');
        Schema::dropIfExists('iclock_user');
        Schema::dropIfExists('iclock_operationlog');
        Schema::dropIfExists('iclock_transaction');
        Schema::dropIfExists('iclock_terminal');
    }
};
