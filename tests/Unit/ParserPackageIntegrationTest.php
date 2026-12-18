<?php

declare(strict_types=1);

use AchyutN\FilamentLogViewer\Contracts\LogParser as ViewerLogParser;
use AchyutN\FilamentLogViewer\Enums\LogLevel as ViewerLogLevel;
use AchyutN\FilamentLogViewer\Parsers\DefaultMailParser;
use AchyutN\FilamentLogViewer\Parsers\DefaultStackTraceParser;
use AchyutN\FilamentLogViewer\Parsers\FileLogParser;
use AchyutN\LaravelLogParser\Contracts\LogParser as PackageLogParser;
use AchyutN\LaravelLogParser\Contracts\MailParser as PackageMailParser;
use AchyutN\LaravelLogParser\Contracts\StackTraceParser as PackageStackTraceParser;
use AchyutN\LaravelLogParser\Enums\LogLevel as PackageLogLevel;
use AchyutN\LaravelLogParser\Parsers\DefaultMailParser as PackageDefaultMailParser;
use AchyutN\LaravelLogParser\Parsers\DefaultStackTraceParser as PackageDefaultStackTraceParser;
use AchyutN\LaravelLogParser\Parsers\FileLogParser as PackageFileLogParser;

it('delegates viewer parser classes to package implementations', function () {
    $fileParser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    expect($fileParser)->toBeInstanceOf(PackageFileLogParser::class)
        ->and($fileParser)->toBeInstanceOf(ViewerLogParser::class)
        ->and(new DefaultMailParser)->toBeInstanceOf(PackageDefaultMailParser::class)
        ->and(new DefaultStackTraceParser)->toBeInstanceOf(PackageDefaultStackTraceParser::class);
});

it('resolves package parser contracts to viewer parser bindings', function () {
    expect(app(PackageLogParser::class))->toBeInstanceOf(FileLogParser::class)
        ->and(app(PackageMailParser::class))->toBeInstanceOf(DefaultMailParser::class)
        ->and(app(PackageStackTraceParser::class))->toBeInstanceOf(DefaultStackTraceParser::class);
});

it('maps package log levels to viewer log levels', function () {
    $file = tempnam(sys_get_temp_dir(), 'viewer-parser-');
    expect($file)->toBeString();

    file_put_contents($file, '[2025-08-09 00:18:13] local.ERROR: Failure');

    try {
        $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);
        $rows = iterator_to_array($parser->parse($file, 'test.log'));

        expect($rows)->toHaveCount(1)
            ->and($rows[0]['log_level'])->toBeInstanceOf(ViewerLogLevel::class)
            ->and($rows[0]['log_level'])->toBe(ViewerLogLevel::ERROR);
    } finally {
        @unlink($file);
    }
});

it('preserves mail date timezone formatting through the viewer wrapper', function () {
    config(['app.timezone' => 'Asia/Kathmandu']);

    $parser = new DefaultMailParser;
    $raw = implode("\n", [
        'From: Achyut <achyut@example.com>',
        'To: Someone <someone@example.com>',
        'Subject: Test Subject',
        'MIME-Version: 1.0',
        'Date: Sat, 09 Aug 2025 12:00:00 +0000',
        'Message-ID: <abc@x.com>',
    ]);

    $details = $parser->parseRaw($raw);

    expect($details['sent_date'] ?? null)->toBe('2025-08-09 05:45:00 PM');
});

it('can parse logs with the standalone package directly', function () {
    $file = tempnam(sys_get_temp_dir(), 'standalone-parser-');
    expect($file)->toBeString();

    file_put_contents($file, '[2025-08-09 00:18:13] local.INFO: Standalone');

    try {
        $parser = new PackageFileLogParser(new PackageDefaultMailParser, new PackageDefaultStackTraceParser);
        $rows = iterator_to_array($parser->parse($file, 'standalone.log'));

        expect($rows)->toHaveCount(1)
            ->and($rows[0]['log_level'])->toBe(PackageLogLevel::INFO)
            ->and($rows[0]['message'])->toBe('Standalone');
    } finally {
        @unlink($file);
    }
});
