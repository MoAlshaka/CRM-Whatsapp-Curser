<?php

namespace App\Services\Monitoring;

use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class BackupService
{
    public function run(): Backup
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $disk = (string) config('monitoring.backup.disk', 'local');
        $directory = trim((string) config('monitoring.backup.directory', 'backups'), '/');
        $timestamp = now()->format('Y-m-d_His');
        $extension = $driver === 'sqlite' ? 'sqlite' : 'sql';
        $relativePath = "{$directory}/backup_{$timestamp}.{$extension}";

        Storage::disk($disk)->makeDirectory($directory);

        match ($driver) {
            'sqlite' => $this->backupSqlite($connection, $disk, $relativePath),
            'mysql' => $this->backupMysql($connection, $disk, $relativePath),
            default => throw new RuntimeException("Unsupported database driver [{$driver}] for backup."),
        };

        $sizeBytes = Storage::disk($disk)->exists($relativePath)
            ? (int) Storage::disk($disk)->size($relativePath)
            : 0;

        return Backup::query()->create([
            'disk' => $disk,
            'path' => $relativePath,
            'driver' => $driver,
            'size_bytes' => $sizeBytes,
            'completed_at' => now(),
        ]);
    }

    public function prune(): int
    {
        $retention = max(1, (int) config('monitoring.backup.retention', 30));

        $stale = Backup::query()
            ->orderByDesc('completed_at')
            ->skip($retention)
            ->take(PHP_INT_MAX)
            ->get();

        $deleted = 0;

        foreach ($stale as $backup) {
            Storage::disk($backup->disk)->delete($backup->path);
            $backup->delete();
            $deleted++;
        }

        return $deleted;
    }

    public function latest(): ?Backup
    {
        return Backup::query()->latest('completed_at')->first();
    }

    private function backupSqlite(string $connection, string $disk, string $relativePath): void
    {
        $database = config("database.connections.{$connection}.database");

        if ($database === ':memory:') {
            Storage::disk($disk)->put(
                $relativePath,
                json_encode($this->manifestPayload(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)
            );

            return;
        }

        if (! is_string($database) || ! File::exists($database)) {
            throw new RuntimeException('SQLite database file not found for backup.');
        }

        Storage::disk($disk)->put($relativePath, File::get($database));
    }

    private function backupMysql(string $connection, string $disk, string $relativePath): void
    {
        $config = config("database.connections.{$connection}");
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? 'root');
        $password = (string) ($config['password'] ?? '');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');

        $passwordArg = $password !== '' ? '--password='.escapeshellarg($password).' ' : '';

        $command = sprintf(
            'mysqldump --host=%s --port=%s --user=%s %s%s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $passwordArg,
            escapeshellarg($database),
        );

        $result = Process::run($command);

        if (! $result->successful()) {
            Storage::disk($disk)->put(
                $relativePath,
                json_encode([
                    ...$this->manifestPayload(),
                    'note' => 'mysqldump unavailable; stored manifest only.',
                    'error' => trim($result->errorOutput()),
                ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)
            );

            return;
        }

        Storage::disk($disk)->put($relativePath, $result->output());
    }

    /**
     * @return array<string, int|string>
     */
    private function manifestPayload(): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'tenants' => (int) DB::table('tenants')->count(),
            'users' => (int) DB::table('users')->count(),
            'messages' => DB::getSchemaBuilder()->hasTable('messages')
                ? (int) DB::table('messages')->count()
                : 0,
        ];
    }
}
