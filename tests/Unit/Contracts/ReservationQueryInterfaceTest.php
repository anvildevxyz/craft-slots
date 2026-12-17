<?php

namespace anvildev\slots\tests\Unit\Contracts;

use anvildev\slots\contracts\ReservationQueryInterface;
use anvildev\slots\tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * ReservationQueryInterface Test
 *
 * Validates the interface defines all required methods.
 */
class ReservationQueryInterfaceTest extends TestCase
{
    public function testInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(ReservationQueryInterface::class));
    }

    #[DataProvider('requiredMethodsProvider')]
    public function testInterfaceDefinesMethod(string $method): void
    {
        $ref = new \ReflectionClass(ReservationQueryInterface::class);
        $this->assertTrue($ref->hasMethod($method), "Missing method: {$method}");
    }

    public static function requiredMethodsProvider(): array
    {
        return [
            ['id'],
            ['siteId'],
            ['userName'],
            ['userEmail'],
            ['userId'],
            ['bookingDate'],
            ['startTime'],
            ['endTime'],
            ['employeeId'],
            ['locationId'],
            ['serviceId'],
            ['status'],
            ['reservationStatus'],
            ['confirmationToken'],
            ['forCurrentUser'],
            ['withEmployee'],
            ['withService'],
            ['withLocation'],
            ['withRelations'],
            // The query-builder methods (orderBy, limit, all, where, ...) are
            // deliberately not declared: see the note in ReservationQueryInterface.
        ];
    }
}
