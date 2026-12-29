<?php

declare(strict_types=1);

namespace Medox\Sendit\Exceptions;

/** Too many calls. Wait a minute: Sendit allows 300 a minute per account. */
class RateLimitException extends SenditException {}
