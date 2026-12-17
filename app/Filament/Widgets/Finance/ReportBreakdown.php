<?php

namespace App\Filament\Widgets\Finance;

use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;

/**
 * A titled table of report rows, with a totals row, for the finance pages.
 */
abstract class ReportBreakdown extends Widget implements HasSchemas
{
    use InteractsWithSchemas, ReadsReportFilters {
        InteractsWithSchemas::__get insteadof ReadsReportFilters;
    }

    protected string $view = 'filament.widgets.schema-widget';

    protected int|string|array $columnSpan = 'full';

    abstract protected function heading(): string;

    /**
     * Column keys of the rows and their headings, in display order. The first column is the row label.
     *
     * @return array<string, string>
     */
    abstract protected function columns(): array;

    /**
     * @return array<int, array<string, string|int|float>>
     */
    abstract protected function rows(): array;

    /**
     * Columns holding counts (summed in the totals row, not shown as money).
     *
     * @return array<int, string>
     */
    protected function countColumns(): array
    {
        return ['count', 'patients'];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function content(Schema $schema): Schema
    {
        $columns = $this->columns();
        $labelKey = array_key_first($columns);

        return $schema->components([
            Section::make($this->heading())
                ->schema([
                    RepeatableEntry::make('rows')
                        ->hiddenLabel()
                        ->state($this->rowsWithTotal())
                        ->placeholder(__('finance.no_data'))
                        ->table(array_map(fn (string $heading): TableColumn => TableColumn::make($heading), array_values($columns)))
                        ->schema(array_map(fn (string $key): TextEntry => $key === $labelKey
                            ? TextEntry::make($key)->weight(fn (?string $state): ?string => $state === self::totalLabel() ? 'bold' : null)
                            : $this->valueEntry($key), array_keys($columns))),
                ]),
        ]);
    }

    protected static function totalLabel(): string
    {
        $label = __('finance.total');

        return is_string($label) ? $label : 'Total';
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 2);
    }

    protected function valueEntry(string $key): TextEntry
    {
        if (in_array($key, $this->countColumns(), true)) {
            return TextEntry::make($key);
        }

        return TextEntry::make($key)
            ->formatStateUsing(fn (float|int|string $state): string => self::money((float) $state))
            ->color(fn (float|int|string $state): ?string => (float) $state < 0 ? 'danger' : null);
    }

    /**
     * @return array<int, array<string, string|int|float>>
     */
    protected function rowsWithTotal(): array
    {
        $rows = $this->rows();

        if (count($rows) < 2) {
            return $rows;
        }

        $columns = array_keys($this->columns());
        $total = [];

        foreach ($columns as $index => $key) {
            $total[$key] = $index === 0 ? self::totalLabel() : array_sum(array_column($rows, $key));
        }

        return [...$rows, $total];
    }
}
