<?php

namespace anvildev\slots\contracts;

/**
 * Query contract for reservations in both Element and ActiveRecord modes.
 */
interface ReservationQueryInterface
{
    /** @param int|int[]|null $value */
    public function id($value): static;

    /** @param mixed $value Site ID, '*' for all sites, or null */
    public function siteId($value): static;

    public function userName(?string $value): static;
    public function userEmail(?string $value): static;
    public function userId(?int $value): static;

    /** @param string|array|null $value Single date, range array, or comparison */
    public function bookingDate(array|string|null $value): static;

    public function startTime(?string $value): static;
    public function endTime(?string $value): static;
    public function employeeId(?int $value): static;
    public function locationId(?int $value): static;
    public function serviceId(?int $value): static;

    /** @param string|string[]|null $value */
    public function status(array|string|null $value): static;

    /** @param string|string[]|null $value */
    public function reservationStatus(array|string|null $value): static;

    public function confirmationToken(?string $value): static;
    public function forCurrentUser(): static;
    public function withEmployee(): static;
    public function withService(): static;
    public function withLocation(): static;
    public function withRelations(): static;

    // orderBy/limit/offset/one/all/sum/count/exists/each/ids/where/
    // andWhere are deliberately not declared here. They used to be,
    // matching Yii QueryTrait's untyped signatures — but Craft 6's real
    // ElementQuery rewrote every one of them with a completely
    // different, typed, Laravel-query-builder-shaped signature
    // (confirmed: e.g. all($columns = ['*']): array, not all($db =
    // null); where($column, $operator = null, $value = null, $boolean
    // = 'and'): static, not where($condition, $params = [])). An
    // interface can't declare a signature incompatible with what
    // implementing classes actually inherit from their real parent:
    // "Declaration ... must be compatible" is a fatal at class-load
    // time on Craft 6, not a runtime error, so there's no way to keep
    // a Craft-5-only declaration here. Every implementing class
    // (ReservationQuery, an ElementQuery subclass) still has all of
    // these from its own base class on both platforms — this interface
    // just stops redeclaring them.
}
