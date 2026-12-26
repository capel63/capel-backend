<?php

namespace App\Services\Admin;

use App\Models\DatabaseBackup;
use App\Models\GoogleDriveConnection;
use App\Services\ActivityLogger;
use App\Services\GoogleDrive\DriveClient;
use App\Services\GoogleDrive\TokenCipher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DatabaseBackups
{
    public const SORTS = ['id', 'fileName', 'fileSize', 'createdAt', 'status'];

    public const DAILY = 'Automated Daily Cron (11:55 PM)';

    public static function page(string $search, string $status, string $sort, string $direction, int $page, int $perPage): array
    {
        $search = trim($search);
        $query = DatabaseBackup::query()
            ->when(in_array($status, ['SUCCESS', 'FAILED'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '\\%_').'%';
                $q->where(fn ($q) => $q->where('fileName', 'like', $like)->orWhere('drivePath', 'like', $like)->orWhere('createdByName', 'like', $like));
            });
        $total = (clone $query)->count();
        $counts = DatabaseBackup::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return [
            'rows' => $query->orderBy(in_array($sort, self::SORTS, true) ? $sort : 'createdAt', $direction === 'asc' ? 'asc' : 'desc')->forPage($page, $perPage)->get(),
            'total' => $total,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
            'counts' => ['all' => (int) $counts->sum(), 'success' => (int) ($counts['SUCCESS'] ?? 0), 'failed' => (int) ($counts['FAILED'] ?? 0)],
        ];
    }

    public static function size(?int $bytes): string
    {
        return $bytes ? number_format($bytes / (1024 * 1024), 2, '.', '').' MB' : '—';
    }

    public static function driveConnected(): bool
    {
        return GoogleDriveConnection::whereKey(1)->exists();
    }

    public static function dump(): array
    {
        $pdo = DB::connection()->getPdo();
        $value = fn ($value) => $value === null ? 'NULL' : (is_int($value) || is_float($value) ? (string) $value : $pdo->quote((string) $value));
        $parts = [
            '-- ========================================================',
            '-- Capel Database Backup',
            '-- Generation Time: '.now()->utc()->format('Y-m-d H:i:s').' UTC',
            '-- Server OS: '.PHP_OS_FAMILY.' / Laravel',
            "-- ========================================================\n",
            'SET FOREIGN_KEY_CHECKS = 0;',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            'SET time_zone = "+00:00";',
            "SET NAMES utf8mb4;\n",
        ];
        $tables = array_map(fn ($row) => array_values((array) $row)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
        foreach ($tables as $table) {
            $name = str_replace('`', '``', $table);
            array_push($parts, '-- --------------------------------------------------------', "-- Table structure for `{$name}`", '-- --------------------------------------------------------', "DROP TABLE IF EXISTS `{$name}`;");
            $parts[] = array_values((array) DB::selectOne("SHOW CREATE TABLE `{$name}`"))[1].";\n";
            $count = (int) DB::table($table)->count();
            if ($count === 0) {
                continue;
            }
            $parts[] = "-- Dumping data for `{$name}` ({$count} rows)";
            $columns = null;
            $batch = [];
            foreach (DB::cursor("SELECT * FROM `{$name}`") as $row) {
                $row = (array) $row;
                $columns ??= implode(', ', array_map(fn ($column) => '`'.str_replace('`', '``', $column).'`', array_keys($row)));
                $batch[] = '('.implode(', ', array_map($value, $row)).')';
                if (count($batch) === 100) {
                    $parts[] = "INSERT INTO `{$name}` ({$columns}) VALUES\n".implode(",\n", $batch).';';
                    $batch = [];
                }
            }
            if ($batch) {
                $parts[] = "INSERT INTO `{$name}` ({$columns}) VALUES\n".implode(",\n", $batch).';';
            }
            $parts[] = '';
        }
        array_push($parts, 'SET FOREIGN_KEY_CHECKS = 1;', '-- ========================================================', '-- Backup completed successfully: '.count($tables).' tables backed up.', '-- ========================================================');

        return [implode("\n", $parts), count($tables)];
    }

    public static function create(?int $userId, string $userName, ?string $trigger = null): array
    {
        if (! self::driveConnected()) {
            throw new AdminError('Google Drive is not connected. Please connect Google Drive in Settings first.');
        }
        $lock = Cache::lock('database-backup', 600);
        if (! $lock->get()) {
            throw new AdminError('A database backup is already in progress. Please wait for it to complete.');
        }
        $now = now('Asia/Kolkata');
        $folderDate = $now->format('d-m-Y');
        $fileName = 'capel_backup_'.$now->format('d-m-Y_H-i-s').'.sql.enc';
        try {
            [$sql, $tables] = self::dump();
            [$fileId, $folderId] = app(DriveClient::class)->uploadBackup(TokenCipher::fromConfig()->encrypt($sql), $fileName, $folderDate);
            $record = DatabaseBackup::create([
                'fileName' => $fileName, 'fileSize' => strlen($sql), 'driveFileId' => $fileId, 'driveFolderId' => $folderId,
                'drivePath' => "Capel Database Backup/{$folderDate}", 'status' => 'SUCCESS', 'createdById' => $userId, 'createdByName' => $userName,
            ]);
        } catch (Throwable $e) {
            rescue(fn () => DatabaseBackup::create([
                'fileName' => $fileName, 'fileSize' => 0, 'drivePath' => "Capel Database Backup/{$folderDate}", 'status' => 'FAILED',
                'errorMessage' => $e->getMessage() ?: 'Backup or Google Drive upload failed', 'createdById' => $userId, 'createdByName' => $userName,
            ]));
            throw new AdminError($e->getMessage() ?: 'Failed to create database backup.');
        } finally {
            $lock->release();
        }
        $size = self::size($record->fileSize);
        $description = $trigger
            ? "Automated daily database backup '{$fileName}' created and stored in Google Drive ({$record->drivePath})"
            : "Created full database backup '{$fileName}' to Google Drive ({$record->drivePath})";
        ActivityLogger::log('CREATE', 'Database Backup', $record->id, $description, $userName,
            newData: ['fileName' => $fileName, 'size' => $size, 'path' => $record->drivePath, 'tables' => $tables] + ($trigger ? ['trigger' => $trigger] : []), userId: $userId);

        return ['record' => $record, 'tables' => $tables, 'size' => $size];
    }

    public static function daily(): ?array
    {
        if (! self::driveConnected()) {
            logger()->warning('Daily database backup skipped: Google Drive is not connected.');

            return null;
        }

        return self::create(null, self::DAILY, 'Automated Daily Cron (11:55 PM IST)');
    }
}
