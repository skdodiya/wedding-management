<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('current_family_id')->references('id')->on('families')->nullOnDelete();
        });

        Schema::create('family_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->boolean('is_active')->default(true);
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['family_id', 'user_id']);
            $table->index(['user_id', 'is_active']);
        });

        Schema::create('weddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('bride_name');
            $table->string('groom_name');
            $table->date('wedding_date')->nullable();
            $table->string('venue')->nullable();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->string('contact_details')->nullable();
            $table->string('image_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('guest_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['wedding_id', 'name']);
        });

        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_category_id')->nullable()->constrained('guest_categories')->nullOnDelete();
            $table->string('name');
            $table->string('invitation_name');
            $table->string('mobile', 30)->nullable();
            $table->string('mobile_normalized', 20)->nullable();
            $table->string('family_group')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['wedding_id', 'mobile_normalized']);
            $table->index(['wedding_id', 'name']);
        });

        Schema::create('invitation_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('image_path');
            $table->unsignedInteger('image_width');
            $table->unsignedInteger('image_height');
            $table->unsignedInteger('text_x')->default(80);
            $table->unsignedInteger('text_y')->default(80);
            $table->unsignedInteger('text_width')->default(600);
            $table->unsignedInteger('text_height')->default(120);
            $table->string('font_family')->default('Noto Sans Gujarati');
            $table->unsignedInteger('font_size')->default(42);
            $table->string('font_color', 20)->default('#4a1c2a');
            $table->string('text_align', 20)->default('center');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invitation_template_id')->constrained()->cascadeOnDelete();
            $table->string('invitation_name');
            $table->string('image_path')->nullable();
            $table->string('generation_status', 30)->default('pending');
            $table->text('generation_error')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['guest_id', 'invitation_template_id']);
        });

        Schema::create('invitation_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('invitation_name');
            $table->string('image_path');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invitation_send_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invitation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 40)->default('whatsapp_personal');
            $table->string('status', 30);
            $table->text('message')->nullable();
            $table->string('share_url')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['wedding_id', 'status']);
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('expense_type', 20);
            $table->string('name');
            $table->timestamps();
            $table->unique(['wedding_id', 'expense_type', 'name']);
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['wedding_id', 'name']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('expense_type', 20);
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('name');
            $table->decimal('total_deal_amount', 12, 2);
            $table->foreignId('paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('expense_date');
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->string('payment_status', 30)->default('unpaid');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['wedding_id', 'expense_type']);
            $table->index(['wedding_id', 'payment_status']);
        });

        Schema::create('expense_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('payment_mode', 30);
            $table->string('transaction_reference')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_advance')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reversal_reason')->nullable();
            $table->timestamps();
            $table->index(['expense_id', 'reversed_at']);
        });

        Schema::create('expense_payment_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_payment_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('expense_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['family_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('expense_attachments');
        Schema::dropIfExists('expense_payment_audits');
        Schema::dropIfExists('expense_payments');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('invitation_send_logs');
        Schema::dropIfExists('invitation_generations');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('invitation_templates');
        Schema::dropIfExists('guests');
        Schema::dropIfExists('guest_categories');
        Schema::dropIfExists('weddings');
        Schema::dropIfExists('family_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_family_id']);
        });
        Schema::dropIfExists('families');
    }
};
