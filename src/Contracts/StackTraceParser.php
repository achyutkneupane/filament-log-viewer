<?php

declare(strict_types=1);

namespace AchyutN\FilamentLogViewer\Contracts;

use Achyutn\LaravelLogParser\Contracts\StackTraceParser as PackageStackTraceParser;

/**
 * @phpstan-type StackTrace array{trace: string}
 */
interface StackTraceParser extends PackageStackTraceParser
{
    /**
     * @return list<StackTrace>
     */
    public function extract(string $rawStack): array;

    public function hasStack(string $raw): bool;
}
