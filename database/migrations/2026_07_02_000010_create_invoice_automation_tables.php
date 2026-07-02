<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('provider')->unique();
            $table->string('label')->nullable();
            $table->string('provider_account_id')->nullable();
            $table->string('provider_email')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->string('token_type')->nullable();
            $table->json('scopes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('disconnected');
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamp('last_refreshed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('issuer_companies', function (Blueprint $table): void {
            $table->id();
            $table->string('parasut_company_id')->unique();
            $table->string('name')->nullable();
            $table->string('legal_name')->nullable();
            $table->string('tax_number')->nullable();
            $table->string('app_url')->nullable();
            $table->timestamp('e_invoicing_activated_at')->nullable();
            $table->boolean('accessible')->nullable();
            $table->string('timezone')->default('Europe/Istanbul');
            $table->boolean('is_active')->default(true);
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issuer_company_id')->constrained()->cascadeOnDelete();
            $table->string('parasut_contact_id');
            $table->string('name');
            $table->string('tax_number')->nullable();
            $table->string('tax_office')->nullable();
            $table->string('email_snapshot')->nullable();
            $table->string('e_invoice_status')->default('unknown');
            $table->string('e_invoice_inbox_address')->nullable();
            $table->timestamp('e_invoice_checked_at')->nullable();
            $table->json('raw_contact_payload')->nullable();
            $table->timestamps();

            $table->unique(['issuer_company_id', 'parasut_contact_id']);
        });

        Schema::create('recurring_invoice_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issuer_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(false);
            $table->unsignedTinyInteger('schedule_day');
            $table->string('schedule_time')->default('09:00');
            $table->string('timezone')->default('Europe/Istanbul');
            $table->string('period_rule')->default('previous_month');
            $table->integer('period_offset_months')->default(0);
            $table->string('auto_send_policy')->default('dry_run_only');
            $table->boolean('first_real_run_requires_approval')->default(true);
            $table->string('duplicate_strategy')->default('block_same_period');
            $table->string('e_document_strategy')->default('auto_check_recipient');
            $table->string('source_sales_invoice_id')->nullable();
            $table->date('source_invoice_date')->nullable();
            $table->timestamp('last_cloned_at')->nullable();
            $table->unsignedInteger('template_version')->default(1);
            $table->string('template_hash');
            $table->string('currency')->default('TRL');
            $table->decimal('expected_total', 12, 2)->nullable();
            $table->json('invoice_payload_template');
            $table->text('email_subject_template');
            $table->text('email_body_template');
            $table->json('to_recipients');
            $table->json('cc_recipients')->nullable();
            $table->json('bcc_recipients')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'schedule_day']);
        });

        Schema::create('template_line_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('recurring_invoice_templates')->cascadeOnDelete();
            $table->integer('sort_order')->default(0);
            $table->string('parasut_product_id')->nullable();
            $table->text('description_template');
            $table->decimal('quantity', 12, 4);
            $table->decimal('unit_price', 12, 4);
            $table->decimal('vat_rate', 5, 2)->nullable();
            $table->string('discount_type')->nullable();
            $table->decimal('discount_value', 12, 4)->nullable();
            $table->string('currency')->nullable();
            $table->json('raw_detail_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('recurring_invoice_templates')->cascadeOnDelete();
            $table->foreignId('issuer_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key')->unique();
            $table->timestamp('scheduled_for');
            $table->date('billing_period_start');
            $table->date('billing_period_end');
            $table->string('billing_period_label');
            $table->string('mode')->default('dry_run');
            $table->string('status')->default('queued');
            $table->text('hold_reason')->nullable();
            $table->json('warnings')->nullable();
            $table->string('template_hash');
            $table->json('rendered_invoice_payload')->nullable();
            $table->text('rendered_email_subject')->nullable();
            $table->text('rendered_email_body')->nullable();
            $table->decimal('amount_total', 12, 2)->nullable();
            $table->string('currency')->nullable();
            $table->string('parasut_sales_invoice_id')->nullable();
            $table->string('parasut_trackable_job_id')->nullable();
            $table->string('parasut_e_document_type')->nullable();
            $table->string('parasut_e_document_id')->nullable();
            $table->string('parasut_invoice_number')->nullable();
            $table->string('parasut_uuid')->nullable();
            $table->string('pdf_storage_path')->nullable();
            $table->string('pdf_sha256')->nullable();
            $table->string('gmail_message_id')->nullable();
            $table->json('duplicate_check_payload')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_code')->nullable();
            $table->text('failure_message')->nullable();
            $table->unsignedInteger('retry_count')->default(0);
            $table->timestamps();

            $table->index(['template_id', 'billing_period_start', 'billing_period_end']);
            $table->index(['status', 'scheduled_for']);
        });

        Schema::create('invoice_run_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_run_id')->constrained()->cascadeOnDelete();
            $table->string('level')->default('info');
            $table->string('event');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('email_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_run_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('gmail');
            $table->json('to_recipients');
            $table->json('cc_recipients')->nullable();
            $table->json('bcc_recipients')->nullable();
            $table->text('subject');
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->string('status')->default('queued');
            $table->text('failure_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('app_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('email_deliveries');
        Schema::dropIfExists('invoice_run_events');
        Schema::dropIfExists('invoice_runs');
        Schema::dropIfExists('template_line_items');
        Schema::dropIfExists('recurring_invoice_templates');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('issuer_companies');
        Schema::dropIfExists('oauth_connections');
    }
};
