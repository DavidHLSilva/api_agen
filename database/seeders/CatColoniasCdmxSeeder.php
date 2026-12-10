<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatColoniasCdmxSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/cat_colonias_cdmx.sql');
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("No fue posible abrir el catálogo de colonias: {$path}");
        }

        $rows = [];
        $lineNumber = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;
                $line = trim($line);

                if ($line === '') {
                    continue;
                }

                $matched = preg_match(
                    "/^INSERT INTO `cat_colonias_cdmx` .*? VALUES \\((\\d+), '([^']*)', (\\d+), '([^']*)', '([^']*)', '([^']*)', '([^']*)'\\);$/",
                    $line,
                    $matches,
                );

                if ($matched !== 1) {
                    throw new RuntimeException(
                        "Formato inválido en cat_colonias_cdmx.sql, línea {$lineNumber}.",
                    );
                }

                $rows[] = [
                    'cve_ent' => (int) $matches[1],
                    'entidad' => $matches[2],
                    'cve_alc' => (int) $matches[3],
                    'alc' => $matches[4],
                    'cve_col' => $matches[5],
                    'colonia' => $matches[6],
                    'clasif' => $matches[7],
                    'activo' => true,
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw new RuntimeException('El catálogo de colonias está vacío.');
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                DB::table('cat_colonias_cdmx')->updateOrInsert(
                    ['cve_col' => $row['cve_col']],
                    $row,
                );
            }
        });
    }
}
