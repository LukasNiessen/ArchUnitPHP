<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

use InvalidArgumentException;

/** An invalid rule, selector, or option supplied to ArchUnitPHP. */
class UserError extends InvalidArgumentException
{
}
