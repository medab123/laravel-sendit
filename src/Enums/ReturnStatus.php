<?php

declare(strict_types=1);

namespace Medox\Sendit\Enums;

/** Where a cancelled or refused parcel is on its way back. */
enum ReturnStatus: string
{
    case Pending = 'RETOUR_PENDING';
    case ToReturn = 'TORETURN';
    case Warehouse = 'RETURN_WAREHOUSE';
    case ToCheck = 'RETURN_TOCHECK';
    case Stock = 'RETURN_STOCK';
    case Seller = 'RETURN_SELLER';
}
