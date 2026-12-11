<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $seenPhones = [];

        DB::table('users')
            ->select(['id', 'phone'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$seenPhones): void {
                foreach ($rows as $row) {
                    $normalized = User::normalizePhone($row->phone);

                    if ($normalized !== null) {
                        if (isset($seenPhones[$normalized])) {
                            $normalized = null;
                        } else {
                            $seenPhones[$normalized] = true;
                        }
                    }

                    if ($row->phone !== $normalized) {
                        DB::table('users')
                            ->where('id', $row->id)
                            ->update(['phone' => $normalized]);
                    }
                }
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_phone_unique');
        });
    }
};
