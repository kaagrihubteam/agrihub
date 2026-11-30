<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->unsignedBigInteger('hidden_for_customer_through_message_id')->nullable();
            $table->unsignedBigInteger('hidden_for_provider_through_message_id')->nullable();
        });

        $hiddenConversations = DB::table('conversations')
            ->select(['id', 'hidden_for_customer_at', 'hidden_for_provider_at'])
            ->where(function (Builder $query): void {
                $query->whereNotNull('hidden_for_customer_at')
                    ->orWhereNotNull('hidden_for_provider_at');
            })
            ->orderBy('id')
            ->cursor();

        foreach ($hiddenConversations as $conversation) {
            $latestMessageId = DB::table('messages')
                ->where('conversation_id', $conversation->id)
                ->max('id');
            $updates = [];

            if ($conversation->hidden_for_customer_at !== null) {
                $updates['hidden_for_customer_through_message_id'] = $latestMessageId;
            }

            if ($conversation->hidden_for_provider_at !== null) {
                $updates['hidden_for_provider_through_message_id'] = $latestMessageId;
            }

            DB::table('conversations')
                ->where('id', $conversation->id)
                ->update($updates);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropColumn([
                'hidden_for_customer_through_message_id',
                'hidden_for_provider_through_message_id',
            ]);
        });
    }
};
