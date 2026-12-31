<?php

namespace App\Modules\Backup\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BackupEngineService
{
    /**
     * Run the backup process and return the backup file path
     */
    public static function run(): string
    {
        $backupDir = storage_path('app/backups');
        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $driver = DB::connection()->getDriverName();
        $dbName = config("database.connections.{$driver}.database");
        $filename = 'backup-'.$dbName.'-'.date('Ymd-His').'.sql';
        $filePath = $backupDir.'/'.$filename;

        try {
            if ($driver === 'mysql') {
                self::runMysqldump($filePath);
            } elseif ($driver === 'pgsql') {
                self::runPgDump($filePath);
            } else {
                throw new Exception("Driver database '{$driver}' tidak didukung untuk command exec dump.");
            }
        } catch (Exception $e) {
            Log::warning("BackupEngine: Command dump failed ({$driver}), falling back to PHP-native backup. Error: ".$e->getMessage());
            // PHP-Native backup fallback
            self::runPhpNativeDump($filePath);
        }

        if (! File::exists($filePath) || File::size($filePath) === 0) {
            throw new Exception('Gagal menghasilkan file backup database.');
        }

        return $filePath;
    }

    public static function buildMysqldumpCommand(string $filePath, ?bool $isMariaDbClient = null): string
    {
        $dbHost = config('database.connections.mysql.host');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbName = config('database.connections.mysql.database');
        $dbPort = config('database.connections.mysql.port', 3306);

        $useMariaDb = $isMariaDbClient ?? is_executable('/usr/bin/mariadb-dump');
        $template = $useMariaDb
            ? 'mariadb-dump --single-transaction --no-tablespaces --skip-ssl-verify-server-cert --host=%s --port=%d --user=%s --password=%s --result-file=%s %s 2>&1'
            : 'mysqldump --single-transaction --no-tablespaces --host=%s --port=%d --user=%s --password=%s --result-file=%s %s 2>&1';

        return sprintf(
            $template,
            escapeshellarg($dbHost),
            (int) $dbPort,
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($filePath),
            escapeshellarg($dbName)
        );
    }

    /**
     * Attempt to run native mysqldump command
     */
    private static function runMysqldump(string $filePath)
    {
        if (! function_exists('exec')) {
            throw new Exception("Fungsi PHP 'exec' dinonaktifkan.");
        }

        $cmd = self::buildMysqldumpCommand($filePath);

        $output = [];
        $returnVar = -1;
        exec($cmd, $output, $returnVar);

        if ($returnVar !== 0) {
            $errorMsg = implode("\n", $output);
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
            throw new Exception("Command mysqldump gagal (Code $returnVar): ".$errorMsg);
        }
    }

    /**
     * Attempt to run native pg_dump command
     */
    private static function runPgDump(string $filePath)
    {
        if (! function_exists('exec')) {
            throw new Exception("Fungsi PHP 'exec' dinonaktifkan.");
        }

        $dbHost = config('database.connections.pgsql.host');
        $dbUser = config('database.connections.pgsql.username');
        $dbPass = config('database.connections.pgsql.password');
        $dbName = config('database.connections.pgsql.database');
        $dbPort = config('database.connections.pgsql.port', 5432);

        putenv('PGPASSWORD='.$dbPass);
        $cmd = sprintf(
            'pg_dump --host=%s --port=%d --username=%s --format=plain --file=%s %s 2>&1',
            escapeshellarg($dbHost),
            (int) $dbPort,
            escapeshellarg($dbUser),
            escapeshellarg($filePath),
            escapeshellarg($dbName)
        );

        $output = [];
        $returnVar = -1;
        exec($cmd, $output, $returnVar);

        // Clear password from env
        putenv('PGPASSWORD');

        if ($returnVar !== 0) {
            $errorMsg = implode("\n", $output);
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
            throw new Exception("Command pg_dump gagal (Code $returnVar): ".$errorMsg);
        }
    }

    /**
     * Robust PHP-Native Backup Engine supporting MySQL and PostgreSQL
     */
    private static function runPhpNativeDump(string $filePath)
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $dbName = config("database.connections.{$driver}.database");

        $handle = fopen($filePath, 'w+');
        if (! $handle) {
            throw new Exception('Tidak dapat membuka file backup untuk menulis: '.$filePath);
        }

        // Write SQL Header
        fwrite($handle, "-- Kasir Jagat Database Backup\n");
        fwrite($handle, '-- Tanggal: '.date('Y-m-d H:i:s')."\n");
        fwrite($handle, '-- Database: '.$dbName."\n");
        fwrite($handle, '-- Driver: '.$driver."\n\n");

        $isMySql = ($driver === 'mysql');
        $quoteChar = $isMySql ? '`' : '"';

        if ($isMySql) {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET NAMES utf8mb4;\n\n");
        } else {
            fwrite($handle, "SET session_replication_role = 'replica';\n\n");
        }

        // Get all tables in database
        $tables = [];
        if ($isMySql) {
            $result = DB::select('SHOW TABLES');
            $keyName = 'Tables_in_'.$dbName;
            foreach ($result as $row) {
                $rowArray = (array) $row;
                if (isset($rowArray[$keyName])) {
                    $tables[] = $rowArray[$keyName];
                } else {
                    $tables[] = reset($rowArray);
                }
            }
        } else {
            // PostgreSQL table query
            $result = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema='public' AND table_type='BASE TABLE'");
            foreach ($result as $row) {
                $rowArray = (array) $row;
                $tables[] = $rowArray['table_name'] ?? reset($rowArray);
            }
        }

        if (empty($tables)) {
            fclose($handle);
            throw new Exception('Tidak ada tabel yang ditemukan di database.');
        }

        foreach ($tables as $table) {
            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, '-- Struktur untuk tabel '.$quoteChar.$table.$quoteChar."\n");
            fwrite($handle, "-- --------------------------------------------------------\n");

            // Drop Table statement
            if ($isMySql) {
                fwrite($handle, 'DROP TABLE IF EXISTS `'.$table."`;\n");

                // Show Create Table
                $createTableResult = DB::select('SHOW CREATE TABLE `'.$table.'`');
                if (! empty($createTableResult)) {
                    $createArray = (array) $createTableResult[0];
                    $createStatement = $createArray['Create Table'] ?? reset($createArray);
                    fwrite($handle, $createStatement.";\n\n");
                }
            } else {
                fwrite($handle, 'DROP TABLE IF EXISTS "'.$table.'" CASCADE;'."\n");

                // Construct basic CREATE TABLE for PostgreSQL
                $colsResult = DB::select("
                    SELECT column_name, data_type, character_maximum_length, is_nullable 
                    FROM information_schema.columns 
                    WHERE table_schema = 'public' AND table_name = :table
                ", ['table' => $table]);

                $colDefs = [];
                foreach ($colsResult as $col) {
                    $def = '"'.$col->column_name.'" '.$col->data_type;
                    if ($col->character_maximum_length) {
                        $def .= '('.$col->character_maximum_length.')';
                    }
                    if ($col->is_nullable === 'NO') {
                        $def .= ' NOT NULL';
                    }
                    $colDefs[] = $def;
                }
                $createStatement = 'CREATE TABLE "'.$table.'" ('.implode(', ', $colDefs).');';
                fwrite($handle, $createStatement."\n\n");
            }

            // Dump data
            fwrite($handle, '-- Dumping data untuk tabel '.$quoteChar.$table.$quoteChar."\n");

            $rowCount = 0;
            $rows = DB::table($table)->cursor();
            $columns = [];
            $first = true;

            foreach ($rows as $row) {
                $rowArray = (array) $row;
                if ($first) {
                    $columns = array_keys($rowArray);
                    $columnsList = implode($quoteChar.', '.$quoteChar, $columns);
                    $first = false;
                }

                $values = [];
                foreach ($rowArray as $val) {
                    if ($val === null) {
                        $values[] = 'NULL';
                    } else {
                        $values[] = $pdo->quote($val);
                    }
                }

                $valuesList = implode(', ', $values);
                fwrite($handle, 'INSERT INTO '.$quoteChar.$table.$quoteChar.' ('.$quoteChar.$columnsList.$quoteChar.') VALUES ('.$valuesList.");\n");
                $rowCount++;
            }

            fwrite($handle, "\n\n");
        }

        // Enable foreign keys
        if ($isMySql) {
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } else {
            fwrite($handle, "SET session_replication_role = 'origin';\n");
        }

        fclose($handle);
    }
}
