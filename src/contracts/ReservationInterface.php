<?php

namespace anvildev\slots\contracts;

use anvildev\slots\elements\Employee;
use anvildev\slots\elements\Location;
use anvildev\slots\elements\Service;
use craft\elements\User;

/**
 * Defines the contract for the ActiveRecord-based Reservation implementation.
 *
 * @property int|null $id
 * @property string|null $uid
 * @property int|null $siteId
 * @property string $userName
 * @property string $userEmail
 * @property string|null $userPhone
 * @property int|null $userId
 * @property string|null $userTimezone
 * @property string $bookingDate
 * @property string $startTime
 * @property string $endTime
 * @property string|null $status
 * @property string|null $notes
 * @property string|null $sessionNotes
 * @property int $quantity
 * @property string $confirmationToken
 * @property bool $notificationSent
 * @property bool $emailReminder24hSent
 * @property bool $emailReminder1hSent
 * @property int|null $employeeId
 * @property int|null $locationId
 * @property int|null $serviceId
 * @property \DateTime|null $dateCreated
 * @property \DateTime|null $dateUpdated
 */
interface ReservationInterface
{
    public function getId(): ?int;
    public function getUid(): ?string;
    public function getUserName(): string;
    public function getUserEmail(): string;
    public function getUserPhone(): ?string;
    public function getUserId(): ?int;
    public function getUserTimezone(): ?string;
    public function customerEmail(): string;
    public function customerName(): string;
    public function getBookingDate(): string;
    public function getStartTime(): string;
    public function getEndTime(): string;
    public function getStatus(): ?string;
    public function getNotes(): ?string;
    public function getSessionNotes(): ?string;
    public function getQuantity(): int;
    public function getConfirmationToken(): string;
    public function getNotificationSent(): bool;
    public function getEmailReminder24hSent(): bool;
    public function getEmailReminder1hSent(): bool;
    public function getSiteId(): ?int;
    public function getEmployeeId(): ?int;
    public function getLocationId(): ?int;
    public function getServiceId(): ?int;
    public function getDateCreated(): ?\DateTime;
    public function getDateUpdated(): ?\DateTime;

    public function getService(): ?Service;
    public function getEmployee(): ?Employee;
    public function getLocation(): ?Location;
    public function getUser(): ?User;


    public function cancel(): bool;
    public function markAsNoShow(): bool;
    public function canBeCancelled(): bool;

    /** Bound to the cancellation policy — see HasCancellationPolicy. */
    public function canBeRescheduled(): bool;
    public function getFormattedDateTime(): string;
    public function getDurationMinutes(): int;
    public function conflictsWith(ReservationInterface $other): bool;
    public function getBookingDateTime(): ?\DateTime;
    public function getStatusLabel(): string;
    public function getManagementUrl(): string;
    public function getCancelUrl(): string;
    public function getIcsUrl(): string;
    public function getCpEditUrl(): ?string;
    public function getTotalPrice(): float;
    public function getPaymentStatus(): string;
    public function recalculateTotals(): void;
    public function getTotalDuration(): int;
    public function save(bool $runValidation = true): bool;
    public function delete(): bool;

    // validate()/getErrors()/hasErrors()/addError() are deliberately not
    // declared here. They used to be, matching Yii Model's untyped
    // signature for Element compatibility — but Craft 6's real
    // validate() signature (CraftCms\Cms\Validation\Concerns\Validates)
    // is now typed and takes a third $throw parameter, and an interface
    // can't declare a signature incompatible with what implementing
    // classes actually inherit: "Declaration ... must be compatible" is
    // a fatal at class-load time on Craft 6, not a runtime error, so
    // there's no way to keep a Craft-5-only declaration here. Every
    // implementing class (Reservation, an Element subclass) still has
    // all four methods from its own base class on both platforms — this
    // interface just stops redeclaring them.
}
