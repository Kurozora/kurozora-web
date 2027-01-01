<?php

namespace App\Support;

use App\Enums\LibraryColumn;
use App\Enums\LibraryLayout;
use App\Enums\LibraryTitleVisibility;
use App\Enums\LibraryViewMode;
use Illuminate\Http\Request;

/**
 * How a library list is laid out.
 */
final class LibraryDisplay
{
    /**
     * The name of the cookie that keeps the layouts of the browser.
     *
     * @var string COOKIE_NAME
     */
    const string COOKIE_NAME = 'library_display';

    /**
     * The key of the list with every status.
     *
     * @var string SINGLE_LIST
     */
    const string SINGLE_LIST = 'list';

    /**
     * The widest a column can be resized to.
     *
     * @var int MAXIMUM_COLUMN_WIDTH
     */
    const int MAXIMUM_COLUMN_WIDTH = 2000;

    /**
     * The kind of the library.
     *
     * @var int $kind
     */
    public int $kind;

    /**
     * Whether the library belongs to the signed-in user.
     *
     * @var bool $isOwner
     */
    public bool $isOwner;

    /**
     * The chosen layout.
     *
     * @var LibraryLayout $layout
     */
    public LibraryLayout $layout;

    /**
     * Whether the screen is too narrow for a table.
     *
     * @var bool $isNarrow
     */
    public bool $isNarrow = false;

    /**
     * When the compact layout shows titles.
     *
     * @var LibraryTitleVisibility $titleVisibility
     */
    public LibraryTitleVisibility $titleVisibility;

    /**
     * Whether the table shows posters.
     *
     * @var bool $showsPoster
     */
    public bool $showsPoster = true;

    /**
     * The width and visibility of the table's columns, in their order.
     *
     * @var array $columns
     */
    public array $columns = [];

    /**
     * Creates the default display of a library kind.
     *
     * @param int  $kind
     * @param bool $isOwner
     */
    public function __construct(int $kind, bool $isOwner)
    {
        $this->kind = $kind;
        $this->isOwner = $isOwner;
        $this->layout = LibraryLayout::Detailed();
        $this->titleVisibility = LibraryTitleVisibility::Always();

        foreach (LibraryColumn::forKind($kind, $isOwner) as $column) {
            $this->columns[$column->value] = [
                'width' => $column->defaultWidth(),
                'isHidden' => $column->isHiddenByDefault(),
            ];
        }
    }

    /**
     * The view mode the browser keeps for a library kind.
     *
     * @param Request $request
     * @param int     $kind
     *
     * @return LibraryViewMode
     */
    public static function viewMode(Request $request, int $kind): LibraryViewMode
    {
        $value = $request->header('X-Library-View') ?? self::entry($request, [$kind . '.view.']);

        return is_numeric($value) && LibraryViewMode::hasValue((int) $value)
            ? LibraryViewMode::fromValue((int) $value)
            : LibraryViewMode::Pages();
    }

    /**
     * The value the browser keeps for a library list.
     *
     * @param Request  $request
     * @param int      $kind
     * @param int|null $status
     * @param bool     $isOwner
     *
     * @return string
     */
    public static function storedValue(Request $request, int $kind, ?int $status, bool $isOwner): string
    {
        $prefix = $kind . '.' . ($status ?? self::SINGLE_LIST) . '.';

        return self::entry($request, $isOwner ? [$prefix] : ['v' . $prefix, $prefix]);
    }

    /**
     * The first entry of the cookie with one of the given prefixes.
     *
     * @param Request  $request
     * @param string[] $prefixes
     *
     * @return string
     */
    protected static function entry(Request $request, array $prefixes): string
    {
        $cookie = $request->cookie(self::COOKIE_NAME);
        $entries = explode('~', is_string($cookie) ? $cookie : '');

        foreach ($prefixes as $candidate) {
            $entry = array_find($entries, fn (string $entry) => str_starts_with($entry, $candidate));

            if ($entry !== null) {
                return substr($entry, strlen($candidate));
            }
        }

        return '';
    }

    /**
     * The display a stored value describes.
     *
     * @param string $value
     * @param int    $kind
     * @param bool   $isOwner
     *
     * @return self
     */
    public static function fromValue(string $value, int $kind, bool $isOwner): self
    {
        $display = new self($kind, $isOwner);
        [$layout, $titleVisibility, $showsPoster, $columns] = array_pad(explode('.', $value), 4, '');

        $display->isNarrow = str_ends_with($layout, 'n');
        $layout = rtrim($layout, 'n');

        if (is_numeric($layout) && LibraryLayout::hasValue((int) $layout)) {
            $display->layout = LibraryLayout::fromValue((int) $layout);
        }

        if (is_numeric($titleVisibility) && LibraryTitleVisibility::hasValue((int) $titleVisibility)) {
            $display->titleVisibility = LibraryTitleVisibility::fromValue((int) $titleVisibility);
        }

        $display->showsPoster = $showsPoster !== '0';
        $display->arrangeColumns($columns);

        return $display;
    }

    /**
     * The layout the list is drawn in.
     *
     * @return LibraryLayout
     */
    public function shownLayout(): LibraryLayout
    {
        return $this->isNarrow && $this->layout->is(LibraryLayout::Table)
            ? LibraryLayout::List()
            : $this->layout;
    }

    /**
     * Whether the table shows a column.
     *
     * @param LibraryColumn $column
     *
     * @return bool
     */
    public function shows(LibraryColumn $column): bool
    {
        return !$this->columns[$column->value]['isHidden']
            && !($this->showsPoster && $column->isBesidePoster());
    }

    /**
     * The table's columns in their order.
     *
     * @return array
     */
    public function orderedColumns(): array
    {
        return array_map(fn (int $value) => LibraryColumn::fromValue($value), array_keys($this->columns));
    }

    /**
     * What the browser needs to arrange the columns.
     *
     * @return array
     */
    public function columnRules(): array
    {
        return array_map(fn (LibraryColumn $column) => [
            'id' => $column->value,
            'width' => $column->defaultWidth(),
            'minimum' => $column->minimumWidth($this->isOwner),
            'isHidden' => $column->isHiddenByDefault(),
            'isBesidePoster' => $column->isBesidePoster(),
        ], LibraryColumn::forKind($this->kind, $this->isOwner));
    }

    /**
     * The style declarations that arrange the table's columns.
     *
     * @return string
     */
    public function columnStyle(): string
    {
        $columns = $this->orderedColumns();
        $lastColumn = array_find_key(array_reverse($columns, true), fn (LibraryColumn $column) => $this->shows($column));
        $declarations = [];

        foreach ($columns as $position => $column) {
            $name = '--library-column-' . $column->value;
            $isLast = $position === $lastColumn;

            $declarations[] = $name . '-order: ' . $position;
            $declarations[] = $name . '-display: ' . ($this->shows($column) ? 'flex' : 'none');
            $declarations[] = $name . '-flex: ' . self::flex($column->value, $this->columns[$column->value]['width'], $isLast);
            $declarations[] = $name . '-handle: ' . ($isLast ? 'none' : 'block');
            $declarations[] = $name . '-inset: ' . ($isLast ? 38 : 0) . 'px';
        }

        return implode('; ', $declarations) . ';';
    }

    /**
     * The flex value of a column.
     *
     * @param int  $column
     * @param int  $width
     * @param bool $isLast
     *
     * @return string
     */
    protected static function flex(int $column, int $width, bool $isLast): string
    {
        $shrink = match (true) {
            $isLast => 1000000000,
            $column === LibraryColumn::Title => 1000000,
            $column === LibraryColumn::Genres => 1000,
            default => 1,
        };

        return ($isLast ? 1 : 0) . ' ' . $shrink . ' ' . $width . 'px';
    }

    /**
     * Applies a stored arrangement to the columns.
     *
     * @param string $value
     *
     * @return void
     */
    protected function arrangeColumns(string $value): void
    {
        $arranged = [];

        foreach (explode('_', $value) as $entry) {
            if (!preg_match('/^(\d{1,2})-(\d{1,4})(h?)$/', $entry, $matches) || !isset($this->columns[(int) $matches[1]])) {
                continue;
            }

            $column = LibraryColumn::fromValue((int) $matches[1]);

            $arranged[$column->value] = [
                'width' => max($column->minimumWidth($this->isOwner), min((int) $matches[2], self::MAXIMUM_COLUMN_WIDTH)),
                'isHidden' => $matches[3] === 'h' && $column->isNot(LibraryColumn::Title),
            ];
        }

        $this->columns = $arranged + $this->columns;
    }
}
