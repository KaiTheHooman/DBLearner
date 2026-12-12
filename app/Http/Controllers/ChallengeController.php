<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ChallengeController extends Controller
{
    public function show($id = 1)
    {
        $challenge = Challenge::findOrFail($id);
        return view('challenge.show', compact('challenge'));
    }

    public function evaluate(Request $request, $id)
    {
        $request->validate([
            'sql_code' => 'required|string|max:10000',
        ]);

        $challenge = Challenge::findOrFail($id);
        $tempDbName = 'sandbox_' . Str::random(12);
        $results = [];
        $allPassed = true;

        try {
            // 1. Cipta database sementara dalam MySQL
            DB::statement("CREATE DATABASE `{$tempDbName}`");

            // 2. Tukar connection 'sandbox' ke database sementara tersebut
            Config::set('database.connections.sandbox.database', $tempDbName);
            DB::purge('sandbox');

            // 3. Jalankan kod SQL yang ditaip oleh user
            DB::connection('sandbox')->unprepared($request->input('sql_code'));

            // 4. Semak struktur database yang terbina menggunakan INFORMATION_SCHEMA
            $expectedTables = $challenge->expected_schema['tables'];

            foreach ($expectedTables as $tableName => $rules) {
                // Semak kewujudan table & column
                $actualColumns = DB::select("
                    SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY
                    FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
                ", [$tempDbName, $tableName]);

                if (empty($actualColumns)) {
                    $results[] = "❌ Table `{$tableName}` tidak dijumpai.";
                    $allPassed = false;
                    continue;
                }

                $results[] = "✅ Table `{$tableName}` berjaya dibina.";
                $mappedCols = collect($actualColumns)->keyBy('COLUMN_NAME');

                foreach ($rules['columns'] as $colName => $colSpec) {
                    if (!$mappedCols->has($colName)) {
                        $results[] = "❌ Column `{$tableName}.{$colName}` hilang.";
                        $allPassed = false;
                        continue;
                    }

                    $actual = $mappedCols->get($colName);

                    if (strtolower($actual->DATA_TYPE) !== strtolower($colSpec['type'])) {
                        $results[] = "❌ Data type untuk `{$tableName}.{$colName}` sepatutnya `{$colSpec['type']}`, tetapi anda guna `{$actual->DATA_TYPE}`.";
                        $allPassed = false;
                    }

                    if ($actual->IS_NULLABLE !== $colSpec['nullable']) {
                        $nullableText = $colSpec['nullable'] === 'NO' ? 'NOT NULL' : 'NULL';
                        $results[] = "❌ Column `{$tableName}.{$colName}` mesti ditetapkan sebagai `{$nullableText}`.";
                        $allPassed = false;
                    }

                    if (!empty($colSpec['key']) && $actual->COLUMN_KEY !== $colSpec['key']) {
                        $results[] = "❌ Key constraint pada `{$tableName}.{$colName}` tidak tepat (Dijangka: {$colSpec['key']}).";
                        $allPassed = false;
                    }
                }

                // Semak Foreign Keys jika ada
                if (!empty($rules['foreign_keys'])) {
                    $actualFks = DB::select("
                        SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
                        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL
                    ", [$tempDbName, $tableName]);

                    $mappedFks = collect($actualFks)->keyBy('COLUMN_NAME');

                    foreach ($rules['foreign_keys'] as $fkCol => $fkSpec) {
                        if (!$mappedFks->has($fkCol)) {
                            $results[] = "❌ Foreign Key pada `{$tableName}.{$fkCol}` tidak dijumpai.";
                            $allPassed = false;
                        } else {
                            $fk = $mappedFks->get($fkCol);
                            if ($fk->REFERENCED_TABLE_NAME !== $fkSpec['references_table'] || $fk->REFERENCED_COLUMN_NAME !== $fkSpec['references_column']) {
                                $results[] = "❌ Foreign Key `{$fkCol}` merujuk ke table/column yang salah.";
                                $allPassed = false;
                            } else {
                                $results[] = "✅ Foreign Key `{$tableName}.{$fkCol}` -> `{$fkSpec['references_table']}.{$fkSpec['references_column']}` sah!";
                            }
                        }
                    }
                }
            }

            if ($allPassed) {
                $results[] = "🎉 TAHNIAH! Semua struktur database dan constraint lulus 100%!";
            }

        } catch (Throwable $e) {
            $allPassed = false;
            $results[] = "⚠️ SQL Syntax Error: " . $e->getMessage();
        } finally {
            // 5. Padam database sementara supaya MySQL sentiasa bersih
            DB::statement("DROP DATABASE IF EXISTS `{$tempDbName}`");
        }

        return response()->json([
            'passed' => $allPassed,
            'feedback' => $results,
        ]);
    }
}