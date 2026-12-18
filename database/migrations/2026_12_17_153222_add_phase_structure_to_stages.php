<?php

use App\Models\SiteStage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('site_stages', function (Blueprint $table) {
            $table->string('phase_key', 60)->nullable()->after('site_id')->index();
        });

        Schema::table('media_attachments', function (Blueprint $table) {
            $table->foreignId('site_stage_id')->nullable()->after('site_request_id')->index();
        });

        // Backfill phase_key from the canonical stage→phase map.
        $phaseMap = [];
        foreach (SiteStage::PHASES as $phase) {
            foreach ($phase['stages'] as $stage) {
                $phaseMap[$stage['key']] = $phase['key'];
            }
        }

        foreach (DB::table('site_stages')->select('id', 'stage')->get() as $row) {
            DB::table('site_stages')
                ->where('id', $row->id)
                ->update(['phase_key' => $phaseMap[$row->stage] ?? 'custom']);
        }

        // Convert legacy flat stages.items setting into grouped stages.phases.
        $items = DB::table('settings')->where('key', 'stages.items')->value('value');
        $items = $items ? json_decode($items, true) : null;

        if (is_array($items) && $items !== [] && ! DB::table('settings')->where('key', 'stages.phases')->exists()) {
            $stages = [];
            foreach ($items as $item) {
                $label = is_array($item) ? trim((string) ($item['label'] ?? '')) : trim((string) $item);
                $key = is_array($item) && ! empty($item['key'])
                    ? trim((string) $item['key'])
                    : Str::slug($label, '_');

                if ($label !== '' && $key !== '') {
                    $stages[] = ['key' => $key, 'label' => $label, 'requires' => []];
                }
            }

            if ($stages !== []) {
                DB::table('settings')->insert([
                    'key' => 'stages.phases',
                    'group' => 'stages',
                    'value' => json_encode([[
                        'key' => 'custom',
                        'label' => 'Project Stages',
                        'gate' => false,
                        'stages' => $stages,
                    ]]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media_attachments', function (Blueprint $table) {
            $table->dropIndex(['site_stage_id']);
            $table->dropColumn('site_stage_id');
        });

        Schema::table('site_stages', function (Blueprint $table) {
            $table->dropIndex(['phase_key']);
            $table->dropColumn('phase_key');
        });
    }
};
