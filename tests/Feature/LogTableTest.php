<?php

declare(strict_types=1);

use AchyutN\FilamentLogViewer\FilamentLogViewer;
use AchyutN\FilamentLogViewer\LogTable;
use AchyutN\FilamentLogViewer\Model\Log;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;

use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->initializeLogs();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('renders the log table page', function () {
    get('/logs')
        ->assertSuccessful()
        ->assertSee('All Logs')
        ->assertSee('Sample log');
});

it('renders the log viewer plugin navigation settings', function () {
    $plugin = filament('filament-log-viewer');

    expect($plugin)->toBeInstanceOf(FilamentLogViewer::class)
        ->and($plugin->getNavigationLabel())->toBe('Log Viewer')
        ->and($plugin->getNavigationGroup())->toBe('System')
        ->and($plugin->getNavigationSort())->toBe(9999)
        ->and($plugin->getNavigationUrl())->toBe('logs')
        ->and($plugin->getPollingTime())->toBeNull();
});

it('honors the plugin authorization callback', function () {
    $plugin = filament('filament-log-viewer');
    $plugin->authorize(fn (): bool => false);

    expect(LogTable::canAccess())->toBeFalse();

    $plugin->authorize(fn (): bool => true);

    expect(LogTable::canAccess())->toBeTrue();
});

it('has table columns', function () {
    livewire(LogTable::class)
        ->assertSuccessful()
        ->assertTableColumnExists('date')
        ->assertTableColumnExists('env')
        ->assertTableColumnExists('log_level')
        ->assertTableColumnExists('message')
        ->assertTableColumnExists('file');
});

it('renders badges for log level and environment columns', function () {
    livewire(LogTable::class)
        ->assertCanRenderTableColumn('log_level')
        ->assertTableColumnExists('log_level', fn (TextColumn $column): bool => $column->isBadge())
        ->assertTableColumnExists('env', fn (TextColumn $column): bool => $column->isBadge());
});

it('has the table view action', function () {
    $table = livewire(LogTable::class)->instance()->getTable();

    expect($table->getFlatActions())->toHaveKey('view');
});

it('has the date filter', function () {
    livewire(LogTable::class)
        ->assertTableFilterExists('date', fn (Filter $filter): bool => $filter->getName() === 'date');
});

it('builds tabs for all pre-parser log levels', function () {
    $tabs = livewire(LogTable::class)->instance()->getTabs();

    expect($tabs)->toHaveKey('')
        ->and(array_keys($tabs))->toContain(
            '',
            'alert',
            'critical',
            'debug',
            'emergency',
            'error',
            'info',
            'notice',
            'warning',
        );
});

it('filters table records by active log level tab', function () {
    livewire(LogTable::class)
        ->set('activeTab', 'info')
        ->assertCountTableRecords(1);

    livewire(LogTable::class)
        ->set('activeTab', 'error')
        ->assertCountTableRecords(3);
});

it('filters table records by date range', function () {
    livewire(LogTable::class)
        ->filterTable('date', [
            'from' => '2024-08-06',
            'until' => '2024-08-06',
        ])
        ->assertCountTableRecords(4)
        ->assertSeeText('Logs from Aug 6, 2024 to Aug 6, 2024');

    livewire(LogTable::class)
        ->filterTable('date', [
            'from' => '2025-01-01',
            'until' => '2025-01-02',
        ])
        ->assertCountTableRecords(0);
});

it('opens the view action with parsed stack traces', function () {
    $record = Log::query()
        ->where('message', 'Sample log with stack trace')
        ->first();

    expect($record)->not->toBeNull();

    livewire(LogTable::class)
        ->mountTableAction('view', $record)
        ->assertSee('#0 /path/to/another_file.php(456): someFunction()');
});

it('clears logs through the header action', function () {
    livewire(LogTable::class)
        ->assertCountTableRecords(4)
        ->callAction('clear')
        ->assertSuccessful();

    expect(file_get_contents(storage_path('logs/laravel.log')))->toBe('');
});
