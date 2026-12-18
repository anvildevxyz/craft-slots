<?php

namespace anvildev\slots\elements\db;

use anvildev\slots\contracts\ReservationQueryInterface;
use anvildev\slots\Slots;
use Craft;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;

/**
 * @method \anvildev\slots\elements\Reservation[]|array all($db = null)
 * @method \anvildev\slots\elements\Reservation|array|null one($db = null)
 * @method \anvildev\slots\elements\Reservation|array|null nth(int $n, ?Connection $db = null)
 */
class ReservationQuery extends ElementQuery implements ReservationQueryInterface
{
    // Craft 6 only. Replaces joinElementTable('slots_reservations') inside
    // the old beforePrepare() (dead there now — see
    // elementQueryBeforeQuery()'s own docblock). Craft 6's own
    // query-building joins this table automatically from the property —
    // confirmed by inspecting the generated SQL directly — but only when
    // it's a real class-level property declaration: assigning to
    // $this->table at runtime (inside init(), tried first) produced no
    // join at all, so the framework must read it before init() runs.
    // Craft 5's own craft\elements\db\ElementQuery declares no $table
    // property at all (it only ever used joinElementTable()), so this is
    // simply an unused extra property there, not a conflict.
    protected string $table = 'slots_reservations';

    public function init(): void
    {
        parent::init();
        // Return all reservation statuses (confirmed, pending, cancelled) by default,
        // rather than relying on Craft's default 'enabled' element status.
        $this->status = null;
    }

    public ?string $userName = null;
    public ?string $userEmail = null;
    public ?string $userPhone = null;
    public ?int $userId = null;
    public array|string|null $bookingDate = null;
    public ?string $startTime = null;
    public ?string $endTime = null;
    public array|string|null $reservationStatus = null;
    public ?int $employeeId = null;
    public ?int $locationId = null;
    public ?int $serviceId = null;
    public ?string $confirmationToken = null;

    private bool $_forCurrentUser = false;

    public function employeeId(?int $value): static
    {
        $this->employeeId = $value;
        return $this;
    }

    public function locationId(?int $value): static
    {
        $this->locationId = $value;
        return $this;
    }

    public function serviceId(?int $value): static
    {
        $this->serviceId = $value;
        return $this;
    }

    public function userName(?string $value): static
    {
        $this->userName = $value;
        return $this;
    }

    public function userEmail(?string $value): static
    {
        $this->userEmail = $value;
        return $this;
    }

    public function userPhone(?string $value): static
    {
        $this->userPhone = $value;
        return $this;
    }

    public function userId(?int $value): static
    {
        $this->userId = $value;
        return $this;
    }

    /**
     * Filter by the currently logged-in user (by userId or email fallback).
     * If no user is logged in, returns no results.
     */
    public function forCurrentUser(): static
    {
        $this->_forCurrentUser = true;
        return $this;
    }

    public function bookingDate(array|string|null $value): static
    {
        $this->bookingDate = $value;
        return $this;
    }

    public function startTime(?string $value): static
    {
        $this->startTime = $value;
        return $this;
    }

    public function endTime(?string $value): static
    {
        $this->endTime = $value;
        return $this;
    }

    public function reservationStatus(array|string|null $value): static
    {
        $this->reservationStatus = $value;
        return $this;
    }

    public function confirmationToken(?string $value): static
    {
        $this->confirmationToken = $value;
        return $this;
    }

    public function withEmployee(): static
    {
        $this->with(['employee']);
        return $this;
    }

    public function withService(): static
    {
        $this->with(['service']);
        return $this;
    }

    public function withLocation(): static
    {
        $this->with(['location']);
        return $this;
    }

    public function withRelations(): static
    {
        $this->with(['employee', 'service', 'location']);
        return $this;
    }

    // statusCondition() is deliberately not overridden here. On Craft 6,
    // its contract changed from returning a plain condition array to a
    // required Closure (CraftCms\Cms\Element\Queries\Concerns\
    // QueriesStatuses::statusCondition(): Closure) — an override here
    // can't satisfy both platforms' contracts with one method body (a
    // Closure return is meaningless to Craft 5's Yii-based caller,
    // which expects an array), and PHP checks a method's declared
    // signature against its parent's at class-load time regardless of
    // whether the method is ever called, so there's no runtime guard
    // for a declaration-level incompatibility like this one.
    //
    // This plugin's 4 custom booking statuses ('confirmed', 'pending',
    // 'cancelled', 'no_show') don't actually need statusCondition() at
    // all, on either platform: every real caller filters by the
    // dedicated reservationStatus() param below (the "simple param
    // filters" loop in beforePrepare()), confirmed by searching the
    // whole codebase — nothing calls find()->status('confirmed') (the
    // overloaded convention statusCondition() existed to support).
    // Removing the override loses no reachable functionality.

    protected function beforePrepare(): bool
    {
        if (!parent::beforePrepare()) {
            return false;
        }

        $t = 'slots_reservations';
        $this->joinElementTable($t);

        // Prevent ID collisions with other element types when AR mode IDs overlap
        $this->subQuery->andWhere(['elements.type' => $this->elementType]);

        $this->query->addSelect([
            "$t.userName", "$t.userEmail", "$t.userPhone", "$t.userId",
            "$t.userTimezone", "$t.bookingDate", "$t.startTime", "$t.endTime",
            "$t.status", "$t.notes", "$t.sessionNotes", "$t.notificationSent", "$t.confirmationToken",
            "$t.employeeId", "$t.locationId", "$t.serviceId", "$t.quantity",
            "$t.emailReminder24hSent", "$t.emailReminder1hSent",
            "$t.siteId AS bookingSiteId",
        ]);

        // Simple param filters (string keys map property name => column name)
        foreach (['userName', 'userEmail', 'userPhone', 'userId', 'startTime', 'endTime', 'reservationStatus' => 'status', 'employeeId', 'locationId', 'serviceId'] as $key => $col) {
            $prop = is_int($key) ? $col : $key;
            if ($this->$prop !== null) {
                $this->subQuery->andWhere(Db::parseParam("$t.$col", $this->$prop));
            }
        }

        if ($this->confirmationToken !== null) {
            $this->subQuery->andWhere(Db::parseParam("$t.confirmationToken", $this->confirmationToken));
        }

        // Current user: match by userId OR email (legacy bookings)
        if ($this->_forCurrentUser) {
            $currentUser = Craft::$app->getUser()->getIdentity();
            $this->subQuery->andWhere($currentUser
                ? ['or', ["$t.userId" => $currentUser->id], ["$t.userEmail" => $currentUser->email]]
                : '1 = 0'
            );
        }

        // Booking date supports operator pairs, 'and' compound conditions, and simple values
        if ($this->bookingDate) {
            $this->_applyBookingDateFilter($t);
        }

        $this->_applyStaffScope($t);

        return true;
    }

    /**
     * Craft 6 only — see beforePrepare()'s own docblock. beforePrepare()
     * is never called there at all as of 6.0.0 (confirmed: Craft's own
     * warnAboutLegacyBeforePrepare() exists specifically to flag this,
     * and reproduced directly — a query built through it silently never
     * joined slots_reservations, selected any of its columns, or applied
     * any custom filter, failing only once something downstream
     * referenced a column from the table that was never joined, with a
     * bare "Unknown column" SQL error nowhere near the real cause).
     * elementQueryBeforeQuery() is the real hook now; $query is a plain
     * Illuminate\Database\Query\Builder (Laravel's, not Yii's — no
     * andWhere(), no $subQuery, no joinElementTable()), and whereParam()/
     * whereDateParam() (Craft's own Builder macros, used the same way by
     * Craft's own core query classes, e.g. AddressQuery) are the direct
     * replacements for Db::parseParam()/Db::parseDateParam() against it.
     * init() above already pointed $table at slots_reservations, which
     * Craft 6 joins automatically from that property — confirmed via the
     * generated SQL — so no explicit join call belongs here at all; same
     * for the elements.type condition, already applied automatically.
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $t = 'slots_reservations';

        $this->query->addSelect([
            "$t.userName", "$t.userEmail", "$t.userPhone", "$t.userId",
            "$t.userTimezone", "$t.bookingDate", "$t.startTime", "$t.endTime",
            "$t.status", "$t.notes", "$t.sessionNotes", "$t.notificationSent", "$t.confirmationToken",
            "$t.employeeId", "$t.locationId", "$t.serviceId", "$t.quantity",
            "$t.emailReminder24hSent", "$t.emailReminder1hSent",
            "$t.siteId AS bookingSiteId",
        ]);

        // Simple param filters (string keys map property name => column name)
        foreach (['userName', 'userEmail', 'userPhone', 'userId', 'startTime', 'endTime', 'reservationStatus' => 'status', 'employeeId', 'locationId', 'serviceId'] as $key => $col) {
            $prop = is_int($key) ? $col : $key;
            if ($this->$prop !== null) {
                $this->query->whereParam("$t.$col", $this->$prop);
            }
        }

        if ($this->confirmationToken !== null) {
            $this->query->whereParam("$t.confirmationToken", $this->confirmationToken);
        }

        // Current user: match by userId OR email (legacy bookings)
        if ($this->_forCurrentUser) {
            $currentUser = Craft::$app->getUser()->getIdentity();
            if ($currentUser) {
                $this->query->where(
                    fn($q) => $q->where("$t.userId", $currentUser->id)->orWhere("$t.userEmail", $currentUser->email)
                );
            } else {
                $this->query->whereRaw('1 = 0');
            }
        }

        // Booking date supports operator pairs, 'and' compound conditions, and simple values
        if ($this->bookingDate) {
            $this->_applyBookingDateFilterCraft6($t);
        }

        $this->_applyStaffScopeCraft6($t);
    }

    /**
     * Craft 6 equivalent of _applyStaffScope() — see that method's own
     * docblock for why this exists at all. whereIn()/whereRaw() on $query
     * (Laravel's Builder) replace andWhere(['employeeId' => $ids])/'0=1'
     * on $subQuery (Yii's), the only change from the original.
     */
    private function _applyStaffScopeCraft6(string $t): void
    {
        if (!Craft::$app instanceof \craft\web\Application) {
            return;
        }

        $ids = Slots::getInstance()?->getPermission()->getStaffEmployeeIds();
        if ($ids === null) {
            return;
        }

        if ($ids === []) {
            $this->query->whereRaw('0=1');
        } else {
            $this->query->whereIn("$t.employeeId", $ids);
        }
    }

    /**
     * Craft 6 equivalent of _applyBookingDateFilter() — see that method's
     * own docblock. whereDateParam() (Craft's own Builder macro) replaces
     * Db::parseDateParam() for the plain-value case; the operator-pair and
     * compound-'and' array shapes aren't QueryParam::parse()'s own
     * convention (confirmed by reading it — it only recognizes an
     * embedded operator prefix inside a single string, like '>=
     * 2024-01-01', not a ['>', '2024-01-01'] pair), so those two still
     * need their own handling, translated to where()/whereDateParam()
     * calls on $query instead of andWhere() on $subQuery.
     */
    private function _applyBookingDateFilterCraft6(string $t): void
    {
        if (!is_array($this->bookingDate)) {
            $this->query->whereDateParam("$t.bookingDate", $this->bookingDate);
            return;
        }

        $bd = $this->bookingDate;

        // Operator format: ['>', '2024-01-01']
        if (count($bd) === 2 && is_string($bd[0]) && in_array($bd[0], ['>', '<', '>=', '<=', '!=', '<>'])) {
            $this->query->where("$t.bookingDate", $bd[0], $bd[1]);
            return;
        }

        // Compound: ['and', '>= 2026-02-01', '<= 2026-02-28']
        if (($bd[0] ?? null) === 'and') {
            foreach (array_slice($bd, 1) as $condition) {
                $this->query->whereDateParam("$t.bookingDate", $condition);
            }
            return;
        }

        $this->query->whereDateParam("$t.bookingDate", $bd);
    }

    /**
     * Limits a staff member to the employees they manage.
     *
     * Callers apply this explicitly too, but it has to live here as well: the
     * native element index builds its own query inside Craft's controller, so a
     * filter applied by our controllers simply never runs for it. Authorisation
     * that only holds when the caller remembers is not authorisation.
     *
     * This is a no-op for everyone else — getStaffEmployeeIds() returns null for
     * admins, for anyone who can manage bookings, and when nobody is logged in.
     */
    private function _applyStaffScope(string $t): void
    {
        // Console and queue runs have no user session to scope against.
        if (!Craft::$app instanceof \craft\web\Application) {
            return;
        }

        $ids = Slots::getInstance()?->getPermission()->getStaffEmployeeIds();
        if ($ids === null) {
            return;
        }

        // An empty managed list means "no bookings", stated explicitly rather
        // than left to how a driver handles an empty IN().
        $this->subQuery->andWhere($ids === [] ? '0=1' : ["$t.employeeId" => $ids]);
    }

    private function _applyBookingDateFilter(string $t): void
    {
        if (!is_array($this->bookingDate)) {
            $this->subQuery->andWhere(Db::parseParam("$t.bookingDate", $this->bookingDate));
            return;
        }

        $bd = $this->bookingDate;

        // Operator format: ['>', '2024-01-01']
        if (count($bd) === 2 && is_string($bd[0]) && in_array($bd[0], ['>', '<', '>=', '<=', '!=', '<>'])) {
            $this->subQuery->andWhere([$bd[0], "$t.bookingDate", $bd[1]]);
            return;
        }

        // Compound: ['and', '>= 2026-02-01', '<= 2026-02-28']
        if (($bd[0] ?? null) === 'and') {
            $conditions = ['and'];
            foreach (array_slice($bd, 1) as $condition) {
                $conditions[] = Db::parseParam("$t.bookingDate", $condition);
            }
            $this->subQuery->andWhere($conditions);
            return;
        }

        $this->subQuery->andWhere(Db::parseParam("$t.bookingDate", $bd));
    }
}
