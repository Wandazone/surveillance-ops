<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footage_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 40)->unique()->nullable();
            $table->string('requester_type', 20)->default('internal')->index(); // internal | external
            $table->string('requester_name', 150);
            $table->string('employee_id', 80)->nullable();
            $table->string('company_organization', 150)->nullable();
            $table->string('employee_or_company_id', 120)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('contact_number', 60);
            $table->string('email', 150)->nullable();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->dateTime('incident_at')->nullable();
            $table->dateTime('incident_occurred_at')->nullable();
            $table->string('incident_location', 180)->nullable();
            $table->string('incident_location_zone', 180)->nullable();
            $table->string('camera_location', 180)->nullable();
            $table->string('camera_id', 100)->nullable();
            $table->string('camera_location_or_id', 180)->nullable();
            $table->dateTime('footage_start_at');
            $table->dateTime('footage_end_at');
            $table->string('purpose', 255);
            $table->text('description');
            $table->json('supporting_documents')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('submitted')->index();
            $table->string('approval_status', 40)->default('pending')->index(); // pending | approved | rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('footage_storage_location', 255)->nullable();
            $table->string('footage_reference_hash', 128)->nullable();
            $table->foreignId('assigned_engineer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('processing_notes')->nullable();
            $table->dateTime('ready_for_review_at')->nullable();
            $table->string('delivery_method', 100)->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->string('final_status', 40)->nullable();
            $table->dateTime('sla_due_at')->nullable();
            $table->timestamps();
        });

        Schema::create('footage_request_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('footage_request_id')->constrained('footage_requests')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 150)->nullable();
            $table->string('event_type', 60)->index();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('room_access_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_number', 40)->unique()->nullable();
            $table->string('tracking_token', 64)->unique();
            $table->string('qr_token', 64)->unique()->nullable();
            $table->string('requester_type', 20)->default('internal')->index(); // internal | external
            $table->string('requester_name', 150);
            $table->string('employee_id', 80)->nullable();
            $table->string('company_organization', 180)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('position', 120)->nullable();
            $table->string('identity_number', 100)->nullable();
            $table->string('contact_number', 60);
            $table->string('email', 150)->nullable();
            $table->text('visit_purpose');
            $table->date('visit_date')->index();
            $table->dateTime('planned_check_in_at');
            $table->dateTime('planned_check_out_at');
            $table->unsignedSmallInteger('number_of_visitors')->default(1);
            $table->unsignedSmallInteger('visitor_count')->default(1);
            $table->json('visitor_list')->nullable();
            $table->string('internal_host_name', 150)->nullable();
            $table->foreignId('internal_host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('host_pic_name', 150)->nullable();
            $table->string('host_pic_contact', 80)->nullable();
            $table->string('room_area', 150)->default('CCTV Operator Room');
            $table->json('supporting_documents')->nullable();
            $table->string('status', 40)->default('submitted')->index();
            $table->foreignId('host_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('host_verified_at')->nullable();
            $table->text('host_verification_notes')->nullable();
            $table->foreignId('security_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('security_reviewed_at')->nullable();
            $table->text('security_review_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('submitted_ip', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('room_access_request_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_access_request_id')->constrained('room_access_requests')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 150)->nullable();
            $table->string('event_type', 60)->index();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('room_visit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('visit_log_number', 40)->unique()->nullable();
            $table->foreignId('room_access_request_id')->nullable()->constrained('room_access_requests')->nullOnDelete();
            $table->boolean('is_walk_in')->default(false)->index();
            $table->string('walk_in_auth_status', 30)->default('approved')->index(); // pending_authorization | approved | rejected
            $table->text('walk_in_justification')->nullable();
            $table->foreignId('walk_in_authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('walk_in_authorized_at')->nullable();
            $table->string('visitor_name', 150);
            $table->string('visitor_type', 20)->default('internal')->index(); // internal | external
            $table->string('department_or_company', 180)->nullable();
            $table->string('identity_reference', 100)->nullable();
            $table->string('contact_number', 60)->nullable();
            $table->text('visit_purpose');
            $table->string('room_area', 150)->default('CCTV Operator Room');
            $table->string('host_pic_name', 150)->nullable();
            $table->string('host_pic', 150)->nullable();
            $table->date('visit_date')->index();
            $table->dateTime('planned_check_in_at')->nullable();
            $table->dateTime('planned_check_out_at')->nullable();
            $table->dateTime('actual_check_in_at')->nullable();
            $table->dateTime('actual_check_out_at')->nullable();
            $table->string('check_in_method', 30)->default('manual'); // qr | manual | walk_in
            $table->foreignId('operator_on_duty_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('scheduled')->index(); // scheduled | checked_in | checked_out | cancelled | overdue
            $table->text('remarks')->nullable();
            $table->json('evidence_photos')->nullable();
            $table->timestamps();
        });

        Schema::create('room_visit_log_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_visit_log_id')->constrained('room_visit_logs')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 150)->nullable();
            $table->string('event_type', 60)->index();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->text('notes')->nullable();
            $table->json('meta')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_visit_log_events');
        Schema::dropIfExists('room_visit_logs');
        Schema::dropIfExists('room_access_request_events');
        Schema::dropIfExists('room_access_requests');
        Schema::dropIfExists('footage_request_events');
        Schema::dropIfExists('footage_requests');
    }
};
