<?php

declare(strict_types=1);

namespace AchyutN\FilamentLogViewer\Parsers;

use AchyutN\FilamentLogViewer\Contracts\LogParser;
use AchyutN\FilamentLogViewer\Contracts\MailParser;
use AchyutN\FilamentLogViewer\Contracts\StackTraceParser;
use AchyutN\FilamentLogViewer\Enums\LogLevel;
use Achyutn\LaravelLogParser\Enums\LogLevel as PackageLogLevel;
use Achyutn\LaravelLogParser\Parsers\FileLogParser as PackageFileLogParser;
use BackedEnum;
use Generator;
use UnexpectedValueException;

/**
 * @phpstan-import-type LogRow from LogParser
 */
class FileLogParser extends PackageFileLogParser implements LogParser
{
    public function __construct(MailParser $mailParser, StackTraceParser $stackTraceParser, ?string $basePath = null)
    {
        parent::__construct($mailParser, $stackTraceParser, $basePath ?? base_path());
    }

    /**
     * @return Generator<int, LogRow>
     */
    public function parse(string $filePath, string $fileName): Generator
    {
        foreach (parent::parse($filePath, $fileName) as $row) {
            $row['log_level'] = $this->toViewerLogLevel($row['log_level']);

            yield $row;
        }
    }

    protected function toViewerLogLevel(BackedEnum $level): LogLevel
    {
        if ($level instanceof LogLevel) {
            return $level;
        }

        if ($level instanceof PackageLogLevel) {
            return LogLevel::from($level->value);
        }

        throw new UnexpectedValueException(sprintf('Unsupported log level [%s].', $level::class));
    }
}
