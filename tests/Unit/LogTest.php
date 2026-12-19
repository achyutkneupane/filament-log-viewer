<?php

declare(strict_types=1);

use AchyutN\FilamentLogViewer\Enums\LogLevel;
use AchyutN\FilamentLogViewer\Model\Log;

beforeEach(function () {
    $this->initializeLogs();
});

describe('getRows', function () {
    it('returns parsed rows from log files', function () {
        $rows = (new Log)->getRows();

        expect($rows)->toHaveCount(4);

        $row = collect($rows)->firstWhere('message', 'Sample log');

        expect($row)->not->toBeNull()
            ->and($row['date'])->toBe('2024-08-06 20:15:00')
            ->and($row['env'])->toBe('local')
            ->and($row['log_level'])->toBe(LogLevel::ERROR)
            ->and($row['file'])->toBe('laravel.log')
            ->and(json_decode($row['stack'], true))->toBe([]);
    });

    it('extracts stack trace entries', function () {
        $rows = (new Log)->getRows();
        $row = collect($rows)->first(fn (array $row): bool => ($row['stack'] ?? '') !== '[]');

        expect($row)->not->toBeNull()
            ->and($row['message'])->toBe('Sample log with stack trace')
            ->and(json_decode($row['stack'], true))->toBe([
                ['trace' => '#0 /path/to/another_file.php(456): someFunction()'],
                ['trace' => '#1 {main}'],
            ]);
    });

    it('skips non-log files', function () {
        $rows = (new Log)->getRows();

        expect(collect($rows)->pluck('file')->unique()->all())
            ->toContain('laravel.log', 'other.log', 'stack-trace.log')
            ->not->toContain('not-a-log.txt');
    });

    it('skips log files larger than the configured maximum', function () {
        config(['filament-log-viewer.max_log_file_size' => 1]);

        $this->writeLog('small.log', '[2024-08-06 20:20:00] local.WARNING: Small log');
        $this->writeLog('huge.log', '[2024-08-06 20:21:00] local.ERROR: Huge log'.PHP_EOL.str_repeat('x', 2048));

        $rows = (new Log)->getRows();

        expect(collect($rows)->pluck('message')->all())
            ->toContain('Small log', 'Sample log')
            ->not->toContain('Huge log');
    });

    it('parses message content without JSON context', function () {
        $this->writeLog('context.log', '[2024-08-06 20:22:00] local.INFO: User logged in {"user_id":42}');

        $row = collect((new Log)->getRows())->firstWhere('file', 'context.log');

        expect($row)->not->toBeNull()
            ->and($row['message'])->toBe('User logged in')
            ->and($row['log_level'])->toBe(LogLevel::INFO)
            ->and(json_decode($row['stack'], true))->toBe([]);
    });

    it('ignores malformed log entries', function () {
        $this->writeLog('malformed.log', "not a log entry\nstill not a log entry");

        $rows = (new Log)->getRows();

        expect(collect($rows)->pluck('file')->all())->not->toContain('malformed.log');
    });

    it('returns an empty array when the log directory does not exist', function () {
        Illuminate\Support\Facades\File::deleteDirectory(storage_path('logs'));

        expect((new Log)->getRows())->toBe([]);
    });
});

describe('destroyAllLogs', function () {
    it('clears log files but leaves non-log files intact', function () {
        $notALog = storage_path('logs/not-a-log.txt');

        Log::destroyAllLogs();

        expect(file_get_contents(storage_path('logs/laravel.log')))->toBe('')
            ->and(file_get_contents(storage_path('logs/other.log')))->toBe('')
            ->and(file_get_contents(storage_path('logs/stack-trace.log')))->toBe('')
            ->and(file_get_contents($notALog))->toBe('This is not a log');
    });
});
