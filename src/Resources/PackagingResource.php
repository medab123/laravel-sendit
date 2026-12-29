<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Packaging offered by Sendit (emballages). */
class PackagingResource extends Resource
{
    protected function path(): string
    {
        return 'packagings';
    }
}
