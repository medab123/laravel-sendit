<?php

declare(strict_types=1);

namespace Medox\Sendit\Enums;

/** Where a parcel is. Sendit may add statuses: read them with tryFrom(). */
enum DeliveryStatus: string
{
    case Pending = 'PENDING';
    case ToPrepare = 'TO_PREPARE';
    case NewDestination = 'NEW_DESTINATION';
    case ToPickUp = 'TOPICKUP';
    case PickedUp = 'PICKEDUP';
    case Warehouse = 'WAREHOUSE';
    case Transit = 'TRANSIT';
    case Distributed = 'DISTRIBUTED';
    case Delivering = 'DELIVERING';
    case Unreachable = 'UNREACHABLE';
    case Postponed = 'POSTPONED';
    case Scheduled = 'SCHEDULED';
    case Delivered = 'DELIVERED';
    case Canceled = 'CANCELED';
    case Rejected = 'REJECTED';

    /** The customer will not get this parcel. */
    public function isFailed(): bool
    {
        return $this === self::Canceled || $this === self::Rejected;
    }

    /** It has left the shop and is still on its way. */
    public function isOnTheWay(): bool
    {
        return match ($this) {
            self::PickedUp, self::Warehouse, self::Transit, self::Distributed, self::Delivering,
            self::Unreachable, self::Postponed, self::Scheduled => true,
            default => false,
        };
    }
}
