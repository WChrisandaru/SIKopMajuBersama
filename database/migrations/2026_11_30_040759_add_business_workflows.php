<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_locks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('revision')->default(0);
        });
        DB::table('ledger_locks')->insert(['id' => 1]);
        Schema::table('loans', function (Blueprint $t) {
            $t->boolean('managed')->default(false);
            $t->decimal('interest_rate', 12, 4)->nullable();
            $t->unsignedInteger('months')->nullable();
            $t->date('first_due')->nullable();
            $t->date('disbursed_on')->nullable();
            $t->string('approved_by')->nullable();
            $t->date('approved_on')->nullable();
            $t->date('closed_on')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('loan_installments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained('loans');
            $t->unsignedInteger('sequence');
            $t->date('due_date');
            $t->unsignedBigInteger('principal');
            $t->unsignedBigInteger('interest');
            $t->unique(['loan_id', 'sequence']);
        });
        Schema::create('arisan_programs', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type');
            $t->string('status')->default('Draft');
            $t->unsignedBigInteger('contribution');
            $t->unsignedBigInteger('entitlement')->nullable();
            $t->unsignedInteger('meeting_count')->nullable();
            $t->date('started_on')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('arisan_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained('arisan_programs');
            $t->foreignId('member_id')->constrained('members');
            $t->unique(['program_id', 'member_id']);
        });
        Schema::create('arisan_meetings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained('arisan_programs');
            $t->unsignedInteger('sequence');
            $t->date('date');
            $t->unique(['program_id', 'sequence']);
        });
        Schema::create('arisan_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained('arisan_programs');
            $t->foreignId('meeting_id')->constrained('arisan_meetings');
            $t->foreignId('member_id')->constrained('members');
            $t->string('status')->default('Terpilih');
            $t->date('purchased_on')->nullable();
            $t->date('delivered_on')->nullable();
            $t->unsignedBigInteger('purchase_amount')->nullable();
            $t->unsignedBigInteger('purchase_fee')->nullable();
            $t->unsignedBigInteger('price_per_gram')->nullable();
            $t->decimal('grams', 12, 4)->nullable();
            $t->string('purity')->nullable();
            $t->string('purchase_proof')->nullable();
            $t->unsignedBigInteger('top_up')->default(0);
            $t->unsignedBigInteger('refund')->default(0);
            $t->unique(['program_id', 'member_id']);
        });
        Schema::table('bill_items', function (Blueprint $t) {
            $t->foreignId('installment_id')->nullable()->constrained('loan_installments');
            $t->foreignId('program_id')->nullable()->constrained('arisan_programs');
            $t->foreignId('meeting_id')->nullable()->constrained('arisan_meetings');
            $t->string('source_key')->nullable()->unique();
            $t->text('reason')->nullable();
            $t->date('assessed_on')->nullable();
            $t->boolean('waived')->default(false);
            $t->date('waived_on')->nullable();
            $t->text('waiver_reason')->nullable();
        });
        Schema::table('cash_entries', function (Blueprint $t) {
            $t->foreignId('loan_id')->nullable()->constrained('loans');
            $t->foreignId('program_id')->nullable()->constrained('arisan_programs');
            $t->foreignId('recipient_id')->nullable()->constrained('arisan_recipients');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Pembalikan migrasi transaksi bisnis memerlukan pemulihan cadangan agar histori tidak hilang.');
    }
};
