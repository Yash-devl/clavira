<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A database dump in plain PHP, through the app's own PDO connection.
 *
 * The live server disables exec/shell_exec/proc_open for PHP, so mysqldump
 * (Symfony Process) cannot run there. This writes the same kind of file:
 * DROP/CREATE for every table, then INSERTs, gzipped, ending with a
 * "-- Dump completed" line so a cut-off file is recognisable.
 */
class DatabaseDumper
{
    private const BATCH = 200;

    /**
     * @return array{file: string, tables: int, rows: int, bytes: int}
     */
    public function dump(string $path): array
    {
        $conn = DB::connection();
        $pdo = $conn->getPdo();
        $driver = $conn->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Cannot dump a {$driver} database.");
        }

        $out = function_exists('gzopen') ? gzopen($path, 'wb6') : fopen($path, 'wb');
        $write = function_exists('gzopen') ? fn ($s) => gzwrite($out, $s) : fn ($s) => fwrite($out, $s);
        if (! $out) {
            throw new RuntimeException('Cannot write '.$path);
        }

        $mysql = $driver !== 'sqlite';
        $q = fn (string $name) => $mysql ? '`'.str_replace('`', '``', $name).'`' : '"'.str_replace('"', '""', $name).'"';

        $write('-- Clavira database dump ('.$driver.', '.$conn->getDatabaseName().")\n");
        $write('-- Started '.now()->toIso8601String()."\n\n");
        if ($mysql) {
            $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
        }

        $tables = $mysql
            ? array_map(fn ($r) => array_values((array) $r)[0], $conn->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            : array_map(fn ($r) => $r->name, $conn->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"));

        $rows = 0;
        foreach ($tables as $table) {
            $create = $mysql
                ? array_values((array) $conn->selectOne('SHOW CREATE TABLE '.$q($table)))[1]
                : $conn->selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table])->sql;

            $write('DROP TABLE IF EXISTS '.$q($table).";\n".$create.";\n\n");

            $batch = [];
            $columns = null;
            foreach ($conn->table($table)->cursor() as $row) {
                $row = (array) $row;
                $columns ??= '('.implode(', ', array_map($q, array_keys($row))).')';
                $batch[] = '('.implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), $row)).')';
                $rows++;

                if (count($batch) >= self::BATCH) {
                    $write('INSERT INTO '.$q($table).' '.$columns." VALUES\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                $write('INSERT INTO '.$q($table).' '.$columns." VALUES\n".implode(",\n", $batch).";\n");
            }
            $write("\n");
        }

        if ($mysql) {
            $write("SET FOREIGN_KEY_CHECKS=1;\n");
        }
        $write('-- Dump completed '.now()->toIso8601String().' ('.count($tables).' tables, '.$rows." rows)\n");

        function_exists('gzopen') ? gzclose($out) : fclose($out);

        return ['file' => $path, 'tables' => count($tables), 'rows' => $rows, 'bytes' => filesize($path)];
    }
}
