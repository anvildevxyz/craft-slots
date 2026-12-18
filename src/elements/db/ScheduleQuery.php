<?php

namespace anvildev\slots\elements\db;

use craft\elements\db\ElementQuery;
use craft\helpers\Db;

/**
 * @method \anvildev\slots\elements\Schedule[]|array all($db = null)
 * @method \anvildev\slots\elements\Schedule|array|null one($db = null)
 * @method \anvildev\slots\elements\Schedule|array|null nth(int $n, ?\yii\db\Connection $db = null)
 */
class ScheduleQuery extends ElementQuery
{
    // Craft 6 only — see ReservationQuery::elementQueryBeforeQuery()'s
    // docblock for the full finding (beforePrepare(), which joined this
    // table below, is never called at all on Craft 6).
    protected string $table = 'slots_schedules';

    public ?int $employeeId = null;
    /** @var string|null Date in Y-m-d format */
    public ?string $activeOn = null;
    public ?bool $enabled = null;

    public function employeeId(?int $value): static
    {
        $this->employeeId = $value;
        return $this;
    }

    public function activeOn(string|\DateTime|null $value): static
    {
        $this->activeOn = $value instanceof \DateTime ? $value->format('Y-m-d') : $value;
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

        $t = 'slots_schedules';
        $this->joinElementTable($t);

        $this->query->addSelect(["$t.workingHours", "$t.startDate", "$t.endDate"]);

        if ($this->enabled !== null) {
            $this->subQuery->andWhere(Db::parseParam('elements.enabled', (int)$this->enabled));
        }

        if ($this->employeeId !== null) {
            $joinOn = '[[assignments.scheduleId]] = [[slots_schedules.id]]';
            $this->subQuery->innerJoin('{{%slots_employee_schedule_assignments}} assignments', $joinOn);
            $this->subQuery->andWhere(Db::parseParam('assignments.employeeId', $this->employeeId));

            $this->query->innerJoin(
                '{{%slots_employee_schedule_assignments}} assignments',
                "$joinOn AND [[assignments.employeeId]] = :empId",
                [':empId' => $this->employeeId]
            );
            $this->query->addSelect(['assignments.sortOrder']);

            // Order by date specificity: both dates > one date > neither
            $this->subQuery->orderBy([
                new \yii\db\Expression('CASE
                    WHEN [[slots_schedules.startDate]] IS NOT NULL AND [[slots_schedules.endDate]] IS NOT NULL THEN 1
                    WHEN [[slots_schedules.startDate]] IS NOT NULL OR [[slots_schedules.endDate]] IS NOT NULL THEN 2
                    ELSE 3
                END'),
                'assignments.sortOrder' => SORT_ASC,
            ]);
        }

        if ($this->activeOn !== null) {
            $this->subQuery->andWhere(['or', ["$t.startDate" => null], ['<=', "$t.startDate", $this->activeOn]]);
            $this->subQuery->andWhere(['or', ["$t.endDate" => null], ['>=', "$t.endDate", $this->activeOn]]);
        }

        return true;
    }

    /**
     * Craft 6 equivalent of beforePrepare() — see ReservationQuery's own
     * elementQueryBeforeQuery() docblock for the full finding. $query (a
     * plain Illuminate\Database\Query\Builder) replaces $subQuery/$query
     * throughout; whereParam() (Craft's own Builder macro) replaces
     * Db::parseParam(); a closure-based join() replaces innerJoin() with
     * a raw ON-condition string and bound parameter; orderByRaw() replaces
     * a yii\db\Expression passed to orderBy(); where(Closure) replaces an
     * ['or', ...] condition array. $table above replaces the explicit
     * joinElementTable() call entirely.
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $t = 'slots_schedules';

        $this->query->addSelect(["$t.workingHours", "$t.startDate", "$t.endDate"]);

        if ($this->enabled !== null) {
            $this->query->whereParam('elements.enabled', (int) $this->enabled);
        }

        if ($this->employeeId !== null) {
            $employeeId = $this->employeeId;
            $this->query->join(
                'slots_employee_schedule_assignments as assignments',
                function($join) use ($t, $employeeId) {
                    $join->on('assignments.scheduleId', '=', "$t.id")
                        ->where('assignments.employeeId', '=', $employeeId);
                }
            );
            $this->query->addSelect(['assignments.sortOrder']);

            // Order by date specificity: both dates > one date > neither
            $this->query->orderByRaw(
                "CASE
                    WHEN `$t`.`startDate` IS NOT NULL AND `$t`.`endDate` IS NOT NULL THEN 1
                    WHEN `$t`.`startDate` IS NOT NULL OR `$t`.`endDate` IS NOT NULL THEN 2
                    ELSE 3
                END"
            );
            $this->query->orderBy('assignments.sortOrder', 'asc');
        }

        if ($this->activeOn !== null) {
            $activeOn = $this->activeOn;
            $this->query->where(fn($q) => $q->whereNull("$t.startDate")->orWhere("$t.startDate", '<=', $activeOn));
            $this->query->where(fn($q) => $q->whereNull("$t.endDate")->orWhere("$t.endDate", '>=', $activeOn));
        }
    }
}
