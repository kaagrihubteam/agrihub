<?php

use Illuminate\Database\Migrations\Migration;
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
        DB::transaction(function (): void {
            $duplicatePairs = DB::table('conversations')
                ->select(['customer_id', 'provider_id'])
                ->groupBy('customer_id', 'provider_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicatePairs as $pair) {
                $conversations = DB::table('conversations')
                    ->where('customer_id', $pair->customer_id)
                    ->where('provider_id', $pair->provider_id)
                    ->orderBy('id')
                    ->get();
                $primaryConversation = $conversations->first();
                $duplicateIds = $conversations->skip(1)->pluck('id');

                DB::table('messages')
                    ->whereIn('conversation_id', $duplicateIds)
                    ->update(['conversation_id' => $primaryConversation->id]);

                DB::table('conversations')
                    ->whereIn('id', $duplicateIds)
                    ->delete();

                DB::table('conversations')
                    ->where('id', $primaryConversation->id)
                    ->update([
                        'equipment_id' => null,
                        'created_at' => $conversations->min('created_at'),
                        'updated_at' => $conversations->max('updated_at'),
                    ]);
            }

            DB::table('conversations')->update(['equipment_id' => null]);
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('conversations', function (Blueprint $table): void {
                if (! Schema::hasIndex('conversations', 'conversations_customer_id_index')) {
                    $table->index('customer_id', 'conversations_customer_id_index');
                }

                if (! Schema::hasIndex('conversations', 'conversations_equipment_id_index')) {
                    $table->index('equipment_id', 'conversations_equipment_id_index');
                }
            });
        }

        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropUnique('conversations_customer_id_provider_id_equipment_id_unique');
            $table->unique(['customer_id', 'provider_id']);
        });
    }

    /**
     * Restore the previous index; merged conversation history cannot be split back apart.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropUnique('conversations_customer_id_provider_id_unique');
            $table->unique(['customer_id', 'provider_id', 'equipment_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('conversations', function (Blueprint $table): void {
                if (Schema::hasIndex('conversations', 'conversations_customer_id_index')) {
                    $table->dropIndex('conversations_customer_id_index');
                }

                if (Schema::hasIndex('conversations', 'conversations_equipment_id_index')) {
                    $table->dropIndex('conversations_equipment_id_index');
                }
            });
        }
    }
};
