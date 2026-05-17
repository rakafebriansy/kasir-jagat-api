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
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $dbName = config('database.connections.mysql.database');
        $filename = 'backup-' . $dbName . '-' . date('Ymd-His') . '.sql';
        $filePath = $backupDir . '/' . $filename;

        try {
            // Attempt 1: Using mysqldump command
            self::runMysqldump($filePath);
        } catch (Exception $e) {
            Log::warning("BackupEngine: mysqldump failed, falling back to PHP-native backup. Error: " . $e->getMessage());
            // Attempt 2: PHP-Native backup fallback
            self::runPhpNativeDump($filePath);
        }

        if (!File::exists($filePath) || File::size($filePath) === 0) {
            throw new Exception("Gagal menghasilkan file backup database.");
        }

        return $filePath;
    }

    /**
     * Attempt to run native mysqldump command
     */
    private static function runMysqldump(string $filePath)
    {
        // Check if exec is disabled
        if (!function_exists('exec')) {
            throw new Exception("Fungsi PHP 'exec' dinonaktifkan.");
        }

        $dbHost = config('database.connections.mysql.host');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');
        $dbName = config('database.connections.mysql.database');
        $dbPort = config('database.connections.mysql.port', 3306);

        // Escape arguments for safety
        $cmd = sprintf(
            'mysqldump --host=%s --port=%d --user=%s --password=%s %s > %s 2>&1',
            escapeshellarg($dbHost),
            (int)$dbPort,
            escapeshellarg($dbUser),
            escapeshellarg($dbPass),
            escapeshellarg($dbName),
            escapeshellarg($filePath)
        );

        $output = [];
        $returnVar = -1;
        exec($cmd, $output, $returnVar);

        if ($returnVar !== 0) {
            $errorMsg = implode("\n", $output);
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
            throw new Exception("Command mysqldump gagal (Code $returnVar): " . $errorMsg);
        }
    }

    /**
     * Robust PHP-Native Backup Engine
     */
    private static function runPhpNativeDump(string $filePath)
    {
        $pdo = DB::connection()->getPdo();
        $dbName = config('database.connections.mysql.database');

        $handle = fopen($filePath, 'w+');
        if (!$handle) {
            throw new Exception("Tidak dapat membuka file backup untuk menulis: " . $filePath);
        }

        // Write SQL Header
        fwrite($handle, "-- Kasir Jagat Database Backup\n");
        fwrite($handle, "-- Tanggal: " . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "-- Database: " . $dbName . "\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET NAMES utf8mb4;\n\n");

        // Get all tables in database
        $tables = [];
        $result = DB::select("SHOW TABLES");
        $keyName = 'Tables_in_' . $dbName;
        
        foreach ($result as $row) {
            $rowArray = (array) $row;
            if (isset($rowArray[$keyName])) {
                $tables[] = $rowArray[$keyName];
            } else {
                // Fallback for cases where key name differs case-sensitively
                $tables[] = reset($rowArray);
            }
        }

        if (empty($tables)) {
            fclose($handle);
            throw new Exception("Tidak ada tabel yang ditemukan di database.");
        }

        foreach ($tables as $table) {
            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- Struktur untuk tabel `" . $table . "`\n");
            fwrite($handle, "-- --------------------------------------------------------\n");
            
            // Drop Table statement
            fwrite($handle, "DROP TABLE IF EXISTS `" . $table . "`;\n");

            // Show Create Table
            $createTableResult = DB::select("SHOW CREATE TABLE `" . $table . "`");
            if (!empty($createTableResult)) {
                $createArray = (array) $createTableResult[0];
                $createStatement = $createArray['Create Table'] ?? reset($createArray);
                fwrite($handle, $createStatement . ";\n\n");
            }

            // Dump data
            fwrite($handle, "-- Dumping data untuk tabel `" . $table . "`\n");
            
            $rowCount = 0;
            DB::table($table)->chunk(500, function ($rows) use ($handle, $table, $pdo, &$rowCount) {
                if ($rows->isEmpty()) {
                    return;
                }

                $columns = array_keys((array) $rows->first());
                $columnsList = implode('`, `', $columns);

                foreach ($rows as $row) {
                    $values = [];
                    foreach ((array)$row as $val) {
                        if ($val === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = $pdo->quote($val);
                        }
                    }
                    
                    $valuesList = implode(', ', $values);
                    fwrite($handle, "INSERT INTO `" . $table . "` (`" . $columnsList . "`) VALUES (" . $valuesList . ");\n");
                    $rowCount++;
                }
            });

            fwrite($handle, "\n\n");
        }

        // Enable foreign keys
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }
}
