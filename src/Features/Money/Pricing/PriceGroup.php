<?php

namespace Wsmallnews\Support\Features\Money\Pricing;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Exceptions\SupportException;

/**
 * One set of priceable rows under a pricing subject: a relation of the subject (the variants of
 * a product) or the subject itself (relation null). The pricing page renders one section per
 * visible group; a hidden group only registers base columns for currency conversion.
 */
final class PriceGroup
{
    /** Key of the group that prices the subject itself. */
    public const SELF = 'self';

    /**
     * @param  string | null  $relation  Relation method on the subject; null = the subject itself
     * @param  string  $label  Section title
     * @param  PriceField[]  $fields  Price fields of every row
     * @param  Closure | null  $query  fn ($query) applied to the relation query: which rows to show and in what order
     * @param  Closure | null  $rowLabel  fn (Model $row, Model $subject): string, the row's title
     * @param  array<string, Closure>  $rowColumns  Read-only description columns: label => fn (Model $row): string
     * @param  Closure | null  $schema  fn (Model $subject, string $currency, array $rows): array, replaces the default section form
     * @param  bool  $visible  false = not shown on the pricing page, its columns are still converted
     */
    public function __construct(
        public readonly ?string $relation,
        public readonly string $label,
        public readonly array $fields,
        public readonly ?Closure $query = null,
        public readonly ?Closure $rowLabel = null,
        public readonly array $rowColumns = [],
        public readonly ?Closure $schema = null,
        public readonly bool $visible = true,
    ) {
        if ($fields === []) {
            throw new SupportException('A price group needs at least one price field.');
        }
    }

    public static function make(?string $relation, string $label, array $fields): self
    {
        return new self($relation, $label, $fields);
    }

    public function query(Closure $query): self
    {
        return new self($this->relation, $this->label, $this->fields, $query, $this->rowLabel, $this->rowColumns, $this->schema, $this->visible);
    }

    public function rowLabel(Closure $rowLabel): self
    {
        return new self($this->relation, $this->label, $this->fields, $this->query, $rowLabel, $this->rowColumns, $this->schema, $this->visible);
    }

    /** @param  array<string, Closure>  $rowColumns */
    public function rowColumns(array $rowColumns): self
    {
        return new self($this->relation, $this->label, $this->fields, $this->query, $this->rowLabel, $rowColumns, $this->schema, $this->visible);
    }

    public function schema(Closure $schema): self
    {
        return new self($this->relation, $this->label, $this->fields, $this->query, $this->rowLabel, $this->rowColumns, $schema, $this->visible);
    }

    /** Keep the group off the pricing page; its base columns are still converted with the site. */
    public function hidden(): self
    {
        return new self($this->relation, $this->label, $this->fields, $this->query, $this->rowLabel, $this->rowColumns, $this->schema, false);
    }

    /** Array key of the group: the relation name, or "self". */
    public function key(): string
    {
        return $this->relation ?? self::SELF;
    }

    public function field(string $name): ?PriceField
    {
        return collect($this->fields)->first(fn (PriceField $field): bool => $field->name === $name);
    }

    public function resolveRowLabel(Model $row, Model $subject): string
    {
        return $this->rowLabel !== null ? (string) ($this->rowLabel)($row, $subject) : '#' . $row->getKey();
    }

    /** @return array<string, string> */
    public function resolveRowColumns(Model $row): array
    {
        return array_map(fn (Closure $value): string => (string) $value($row), $this->rowColumns);
    }
}
