<?php

declare(strict_types=1);

namespace AchyutN\FilamentLogViewer\Parsers;

use AchyutN\FilamentLogViewer\Contracts\MailParser;
use AchyutN\FilamentLogViewer\Enums\LogLevel;
use AchyutN\LaravelLogParser\Enums\LogLevel as PackageLogLevel;
use AchyutN\LaravelLogParser\Parsers\DefaultMailParser as PackageDefaultMailParser;

class DefaultMailParser extends PackageDefaultMailParser implements MailParser
{
    public function parse(array $mailLine, string $file): ?array
    {
        $row = parent::parse($mailLine, $file);

        if ($row === null) {
            return null;
        }

        $level = $row['log_level'];
        if ($level instanceof PackageLogLevel) {
            $row['log_level'] = LogLevel::from($level->value);
        }

        return $row;
    }
}
