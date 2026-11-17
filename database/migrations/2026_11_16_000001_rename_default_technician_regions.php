<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'North Region' => 'Cilodong, Depok, Jawa Barat',
            'Central Region' => 'Beji, Depok, Jawa Barat',
            'South Region' => 'Sukmajaya, Depok, Jawa Barat',
        ] as $oldName => $newName) {
            DB::table('regions')
                ->where('name', $oldName)
                ->update(['name' => $newName]);
        }
    }

    public function down(): void
    {
        foreach ([
            'Cilodong, Depok, Jawa Barat' => 'North Region',
            'Beji, Depok, Jawa Barat' => 'Central Region',
            'Sukmajaya, Depok, Jawa Barat' => 'South Region',
        ] as $newName => $oldName) {
            DB::table('regions')
                ->where('name', $newName)
                ->update(['name' => $oldName]);
        }
    }
};
