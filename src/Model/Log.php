<?php

declare(strict_types=1);

namespace AchyutN\FilamentLogViewer\Model;

use AchyutN\FilamentLogViewer\Enums\LogLevel;
use AchyutN\LaravelLogParser\Parsers\DefaultStackTraceParser;
use AchyutN\LaravelLogParser\Parsers\FileLogParser;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

final class Log extends Model
{
    use Sushi;

    /** @var string[] */
    protected array $schema = [
        'log_level' => 'string',
        'date' => 'datetime',
        'env' => 'string',
        'message' => 'string',
        'file' => 'string',
        'stack' => 'string',
    ];

    public static function destroyAllLogs(): void
    {
        $logFilePath = storage_path('logs');
        if (! is_dir($logFilePath)) {
            return;
        }
        $files = scandir($logFilePath);

        foreach ($files as $file) {
            $filePath = $logFilePath.'/'.$file;
            if (is_file($filePath) && pathinfo($file, PATHINFO_EXTENSION) === 'log') {
                file_put_contents($filePath, '');
            }
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function getRows(): array
    {
        $logDir = storage_path('logs');
        if (! is_dir($logDir)) {
            return [];
        }

        $maxFileSize = config('filament-log-viewer.max_log_file_size', 2048) * 1024;

        $logFiles = array_filter(
            scandir($logDir) ?: [],
            fn (string $file): bool => is_file("$logDir/$file")
                && pathinfo($file, PATHINFO_EXTENSION) === 'log'
                && filesize("$logDir/$file") <= $maxFileSize
        );

        $fileParser = new FileLogParser;
        $stackTraceParser = new DefaultStackTraceParser;
        $logs = [];

        foreach ($logFiles as $file) {
            foreach ($fileParser->parse("$logDir/$file", $file) as $row) {
                $logs[] = [
                    'log_level' => LogLevel::from($row['log_level']->value),
                    'date' => $row['date'],
                    'env' => $row['env'],
                    'message' => $row['message'],
                    'file' => $row['file'],
                    'stack' => json_encode($stackTraceParser->extract($row['raw_stack'])),
                ];
            }
        }

        return $logs;
    }

    protected function casts(): array
    {
        return [
            'log_level' => LogLevel::class,
            'stack' => 'array',
        ];
    }
}
