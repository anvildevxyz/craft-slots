<?php

namespace anvildev\slots\elements\db;

use craft\elements\db\ElementQuery;
use craft\helpers\Db;

/**
 * @method \anvildev\slots\elements\BlackoutDate[]|array all($db = null)
 * @method \anvildev\slots\elements\BlackoutDate|array|null one($db = null)
 * @method \anvildev\slots\elements\BlackoutDate|array|null nth(int $n, ?Connection $db = null)
 */
class BlackoutDateQuery extends ElementQuery
{
    // Craft 6 only — see ReservationQuery::elementQueryBeforeQuery()'s
    // docblock for the full finding (beforePrepare(), which joined this
    // table below, is never called at all on Craft 6).
    protected string $table = 'slots_blackout_dates';

    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?bool $isActive = null;
    public array|int|null $locationId = null;
    public array|int|null $employeeId = null;

    public function startDate(?string $value): static
    {
        $this->startDate = $value;
        return $this;
    }

    public function endDate(?string $value): static
    {
        $this->endDate = $value;
        return $this;
    }

    public function isActive(?bool $value): static
    {
        $this->isActive = $value;
        return $this;
    }

    public function locationId(array|int|null $value): static
    {
        $this->locationId = $value;
        return $this;
    }

    public function employeeId(array|int|null $value): static
    {
        $this->employeeId = $value;
        return $this;
    }

    protected function beforePrepare(): bool
    {
        if (!parent::beforePrepare()) {
            return false;
        }

        $t = 'slots_blackout_dates';
        $this->joinElementTable($t);

        $this->query->addSelect(["$t.startDate", "$t.endDate", "$t.isActive"]);

        foreach (['startDate', 'endDate'] as $param) {
            if ($this->$param !== null) {
                $this->subQuery->andWhere(Db::parseParam("$t.$param", $this->$param));
            }
        }

        if ($this->isActive !== null) {
            $this->subQuery->andWhere(Db::parseParam("$t.isActive", (int) $this->isActive));
        }

        // Filter by location/employee via junction tables
        foreach ([
            'locationId' => ['slots_blackout_dates_locations', 'locationId', 'blackoutDateId'],
            'employeeId' => ['slots_blackout_dates_employees', 'employeeId', 'blackoutDateId'],
        ] as $prop => [$junctionTable, $fk, $pk]) {
            if ($this->$prop !== null) {
                $this->subQuery->andWhere([
                    'in', 'elements.id',
                    (new \craft\db\Query())
                        ->select([$pk])
                        ->from("{{%$junctionTable}}")
                        ->where(['in', $fk, (array)$this->$prop]),
                ]);
            }
        }

        return true;
    }

    /**
     * Craft 6 equivalent of beforePrepare() — see ReservationQuery's own
     * elementQueryBeforeQuery() docblock for the full finding. $query (a
     * plain Illuminate\Database\Query\Builder) replaces $subQuery/$query
     * throughout; whereParam() (Craft's own Builder macro) replaces
     * Db::parseParam(). The junction-table IN-subquery is executed
     * eagerly here (craft\db\Query, genuinely still Yii-based — confirmed
     * project-wide this session — still works fine standalone, just not
     * passed directly into Laravel's whereIn(), which doesn't accept a
     * Yii Query as a subquery argument) and the resulting ids passed to
     * whereIn() as a plain array; Laravel already handles an empty array
     * there as "no match" with no empty-IN() SQL error, same end result
     * as the original ['in', ...] condition with no handles resolving.
     * $table above replaces the explicit joinElementTable() call
     * entirely.
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $t = 'slots_blackout_dates';

        $this->query->addSelect(["$t.startDate", "$t.endDate", "$t.isActive"]);

        foreach (['startDate', 'endDate'] as $param) {
            if ($this->$param !== null) {
                $this->query->whereParam("$t.$param", $this->$param);
            }
        }

        if ($this->isActive !== null) {
            $this->query->whereParam("$t.isActive", (int) $this->isActive);
        }

        // Filter by location/employee via junction tables
        foreach ([
            'locationId' => ['slots_blackout_dates_locations', 'locationId', 'blackoutDateId'],
            'employeeId' => ['slots_blackout_dates_employees', 'employeeId', 'blackoutDateId'],
        ] as $prop => [$junctionTable, $fk, $pk]) {
            if ($this->$prop !== null) {
                $ids = (new \craft\db\Query())
                    ->select([$pk])
                    ->from("{{%$junctionTable}}")
                    ->where(['in', $fk, (array) $this->$prop])
                    ->column();
                $this->query->whereIn('elements.id', $ids);
            }
        }
    }

    // statusCondition() is deliberately not overridden here. On Craft 6,
    // its contract changed from returning a plain condition array to a
    // required Closure (CraftCms\Cms\Element\Queries\Concerns\
    // QueriesStatuses::statusCondition(): Closure) — an override here
    // can't satisfy both platforms' contracts with one method body, and
    // PHP checks a method's declared signature against its parent's at
    // class-load time regardless of whether it's ever called, so
    // there's no runtime guard for a declaration-level incompatibility
    // like this one (see ReservationQuery::beforePrepare()'s matching
    // comment for the same finding there).
    //
    // 'active'/'inactive' don't actually need statusCondition() at all,
    // on either platform: isActive() above (applied via the standard
    // $this->subQuery->andWhere() pattern in beforePrepare()) already
    // does exactly this, and nothing in the codebase calls
    // find()->status('active') (the overloaded convention
    // statusCondition() existed to support). Removing the override
    // loses no reachable functionality.
}
