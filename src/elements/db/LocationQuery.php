<?php

namespace anvildev\slots\elements\db;

use craft\elements\db\ElementQuery;
use craft\helpers\Db;

/**
 * @method \anvildev\slots\elements\Location[]|array all($db = null)
 * @method \anvildev\slots\elements\Location|array|null one($db = null)
 * @method \anvildev\slots\elements\Location|array|null nth(int $n, ?\yii\db\Connection $db = null)
 */
class LocationQuery extends ElementQuery
{
    // Craft 6 only — see ReservationQuery::elementQueryBeforeQuery()'s
    // docblock for the full finding (beforePrepare(), which joined this
    // table below, is never called at all on Craft 6).
    protected string $table = 'slots_locations';

    public ?string $timezone = null;
    public ?bool $enabled = null;

    public function timezone(?string $value): static
    {
        $this->timezone = $value;
        return $this;
    }

    public function enabled(?bool $value = true): static
    {
        $this->enabled = $value;
        return $this;
    }

    protected function beforePrepare(): bool
    {
        if (!parent::beforePrepare()) {
            return false;
        }

        $t = 'slots_locations';
        $this->joinElementTable($t);

        $this->query->addSelect([
            "$t.timezone", "$t.addressLine1", "$t.addressLine2",
            "$t.locality", "$t.administrativeArea", "$t.postalCode", "$t.countryCode",
        ]);

        if ($this->enabled !== null) {
            $this->subQuery->andWhere(Db::parseParam('elements.enabled', (int)$this->enabled));
        }

        if ($this->timezone !== null) {
            $this->subQuery->andWhere(Db::parseParam("$t.timezone", $this->timezone));
        }

        return true;
    }

    /**
     * Craft 6 equivalent of beforePrepare() — see ReservationQuery's own
     * elementQueryBeforeQuery() docblock for the full finding. $query (a
     * plain Illuminate\Database\Query\Builder) replaces $subQuery/$query
     * throughout; whereParam() (Craft's own Builder macro) replaces
     * Db::parseParam(). $table above replaces the explicit
     * joinElementTable() call entirely.
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $t = 'slots_locations';

        $this->query->addSelect([
            "$t.timezone", "$t.addressLine1", "$t.addressLine2",
            "$t.locality", "$t.administrativeArea", "$t.postalCode", "$t.countryCode",
        ]);

        if ($this->enabled !== null) {
            $this->query->whereParam('elements.enabled', (int) $this->enabled);
        }

        if ($this->timezone !== null) {
            $this->query->whereParam("$t.timezone", $this->timezone);
        }
    }
}
