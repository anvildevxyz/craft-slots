<?php

namespace anvildev\slots\elements\db;

use Craft;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;
use yii\db\Expression;

/**
 * @method \anvildev\slots\elements\Employee[]|array all($db = null)
 * @method \anvildev\slots\elements\Employee|array|null one($db = null)
 * @method \anvildev\slots\elements\Employee|array|null nth(int $n, ?\yii\db\Connection $db = null)
 */
class EmployeeQuery extends ElementQuery
{
    // Craft 6 only — see ReservationQuery::elementQueryBeforeQuery()'s
    // docblock for the full finding (beforePrepare(), which joined this
    // table below, is never called at all on Craft 6).
    protected string $table = 'slots_employees';

    public ?int $userId = null;
    public ?int $locationId = null;
    public ?int $serviceId = null;
    public ?bool $enabled = null;

    public function userId(?int $value): static
    {
        $this->userId = $value;
        return $this;
    }

    public function locationId(?int $value): static
    {
        $this->locationId = $value;
        return $this;
    }

    /**
     * Employees assigned to this location, or with no location (available everywhere).
     * Prefer this over andWhere(['or', [col => $id], [col => null]]) — Craft 6's
     * ElementQuery andWhere() corrupts null hashes into literal "?IS? ?NULL?".
     */
    public ?int $matchingLocationId = null;

    public function matchingLocation(?int $value): static
    {
        $this->matchingLocationId = $value;
        return $this;
    }

    public function serviceId(?int $value): static
    {
        $this->serviceId = $value;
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

        $t = 'slots_employees';
        $this->joinElementTable($t);

        $this->query->addSelect([
            "$t.userId", "$t.locationId", "$t.email", "$t.workingHours", "$t.serviceIds",
        ]);

        foreach (['userId', 'locationId'] as $param) {
            if ($this->$param !== null) {
                $this->subQuery->andWhere(Db::parseParam("$t.$param", $this->$param));
            }
        }

        if ($this->matchingLocationId !== null) {
            $this->subQuery->andWhere([
                'or',
                ["$t.locationId" => $this->matchingLocationId],
                ["$t.locationId" => null],
            ]);
        }

        if ($this->enabled !== null) {
            $this->subQuery->andWhere(Db::parseParam('elements.enabled', (int)$this->enabled));
        }

        if ($this->serviceId !== null) {
            $id = (int)$this->serviceId;
            $db = Craft::$app->getDb();

            if ($db->getIsPgsql()) {
                $this->subQuery->andWhere(
                    new Expression(
                        '[[slots_employees.serviceIds]]::jsonb @> :serviceId::jsonb',
                        [':serviceId' => json_encode([$id])],
                    )
                );
            } else {
                $this->subQuery->andWhere(
                    new Expression(
                        'JSON_CONTAINS([[slots_employees.serviceIds]], :serviceId)',
                        [':serviceId' => json_encode($id)],
                    )
                );
            }
        }

        return true;
    }

    /**
     * Craft 6 equivalent of beforePrepare() — see ReservationQuery's own
     * elementQueryBeforeQuery() docblock for the full finding. $query (a
     * plain Illuminate\Database\Query\Builder) replaces $subQuery/$query
     * throughout; whereParam() (Craft's own Builder macro) replaces
     * Db::parseParam(); whereRaw() with positional (?) bindings replaces
     * a yii\db\Expression's named (:serviceId) one — Laravel's query
     * builder doesn't bind named placeholders in raw SQL the way Yii's
     * does — and [[column]] (Yii's own quoting syntax, meaningless to
     * Laravel's raw SQL) becomes a literal backtick- or double-quote-
     * quoted identifier, matching whichever quoting the targeted
     * database actually uses. $table above replaces the explicit
     * joinElementTable() call entirely.
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $t = 'slots_employees';

        $this->query->addSelect([
            "$t.userId", "$t.locationId", "$t.email", "$t.workingHours", "$t.serviceIds",
        ]);

        foreach (['userId', 'locationId'] as $param) {
            if ($this->$param !== null) {
                $this->query->whereParam("$t.$param", $this->$param);
            }
        }

        if ($this->matchingLocationId !== null) {
            $locationId = $this->matchingLocationId;
            $this->query->where(
                fn($q) => $q->where("$t.locationId", $locationId)->orWhereNull("$t.locationId")
            );
        }

        if ($this->enabled !== null) {
            $this->query->whereParam('elements.enabled', (int) $this->enabled);
        }

        if ($this->serviceId !== null) {
            $id = (int) $this->serviceId;
            $db = Craft::$app->getDb();

            if ($db->getIsPgsql()) {
                $this->query->whereRaw('"slots_employees"."serviceIds"::jsonb @> ?::jsonb', [json_encode([$id])]);
            } else {
                $this->query->whereRaw('JSON_CONTAINS(`slots_employees`.`serviceIds`, ?)', [json_encode($id)]);
            }
        }
    }
}
