<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('regions', 'province')) {
            Schema::table('regions', function (Blueprint $table) {
                $table->string('province')->default('Lainnya')->after('name');
            });
        }

        if (Schema::hasColumn('regions', 'code')) {
            return;
        }

        foreach ([
            'Cilodong, Depok, Jawa Barat' => ['Bandung', 'Jawa Barat'],
            'Beji, Depok, Jawa Barat' => ['Bekasi', 'Jawa Barat'],
            'Sukmajaya, Depok, Jawa Barat' => ['Depok', 'Jawa Barat'],
        ] as $oldName => [$city, $province]) {
            DB::table('regions')
                ->where('name', $oldName)
                ->update(['name' => $city, 'province' => $province]);
        }

        $locations = [
            'Jawa Tengah' => ['Semarang', 'Surakarta', 'Magelang', 'Pekalongan', 'Tegal', 'Salatiga'],
            'Jawa Barat' => ['Cirebon', 'Bogor', 'Sukabumi', 'Tasikmalaya'],
            'Jawa Timur' => ['Surabaya', 'Malang', 'Kediri', 'Madiun', 'Batu'],
            'Daerah Istimewa Yogyakarta' => ['Yogyakarta', 'Bantul', 'Sleman', 'Kulon Progo'],
            'DKI Jakarta' => ['Jakarta Pusat', 'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur'],
        ];

        $now = now();

        foreach ($locations as $province => $cities) {
            foreach ($cities as $city) {
                DB::table('regions')->updateOrInsert(
                    ['name' => $city],
                    ['province' => $province, 'created_at' => $now, 'updated_at' => $now],
                );
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'Bandung' => 'Cilodong, Depok, Jawa Barat',
            'Bekasi' => 'Beji, Depok, Jawa Barat',
            'Depok' => 'Sukmajaya, Depok, Jawa Barat',
        ] as $city => $oldName) {
            DB::table('regions')
                ->where('name', $city)
                ->update(['name' => $oldName]);
        }

        Schema::table('regions', function (Blueprint $table) {
            $table->dropColumn('province');
        });
    }
};
