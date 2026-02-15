<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['users', 'companies', 'employees', 'company_invitations'];

        foreach ($tables as $tableName) {
            // 1. Agregar columna nullable sin unique
            if (! Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('uuid', 36)->nullable()->after('id');
                });
            }

            // 2. Llenar UUIDs
            $records = DB::table($tableName)->whereNull('uuid')->orWhere('uuid', '')->get();
            foreach ($records as $record) {
                DB::table($tableName)
                    ->where('id', $record->id)
                    ->update(['uuid' => Str::uuid()->toString()]);
            }

            // 3. Agregar unique index manualmente
            try {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->unique('uuid', $tableName . '_uuid_unique');
                });
            } catch (\Exception $e) {
                // Index ya existe, ignorar
            }
        }
    }

    public function down(): void
    {
        $tables = ['users', 'companies', 'employees', 'company_invitations'];

        foreach ($tables as $tableName) {
            if (Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropIndex($tableName . '_uuid_unique');
                    $table->dropColumn('uuid');
                });
            }
        }
    }
};