<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_returns', function (Blueprint $table) {
            $table->text('receipt_note')->nullable();
            $table->text('refund_note')->nullable();
            $table->unsignedBigInteger('refund_amount')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('restocked_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
        });

        $unassigned = DB::table('consultations')
            ->where(fn ($query) => $query->whereNull('assigned_to')->orWhereNotIn(
                'assigned_to', DB::table('users')->select('id')->where('role', 'pharmacist')
            ));
        (clone $unassigned)->where('workflow_status', 'processing')
            ->update(['workflow_status' => 'pending', 'assigned_to' => null]);
        $unassigned->where('workflow_status', 'information_needed')->update(['assigned_to' => null]);
    }

    public function down(): void
    {
        Schema::table('order_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
            $table->dropConstrainedForeignId('refunded_by');
            $table->dropColumn(['receipt_note', 'refund_note', 'refund_amount', 'received_at', 'restocked_at', 'refunded_at']);
        });
    }
};
