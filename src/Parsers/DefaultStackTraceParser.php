<?php

declare(strict_types=1);

namespace AchyutN\FilamentLogViewer\Parsers;

use AchyutN\FilamentLogViewer\Contracts\StackTraceParser;
use Achyutn\LaravelLogParser\Parsers\DefaultStackTraceParser as PackageDefaultStackTraceParser;

class DefaultStackTraceParser extends PackageDefaultStackTraceParser implements StackTraceParser {}
