<?php

declare(strict_types=1);

namespace Medox\Sendit\Resources;

/** Invoices (factures). */
class InvoiceResource extends Resource
{
    protected function path(): string
    {
        return 'invoices';
    }
}
