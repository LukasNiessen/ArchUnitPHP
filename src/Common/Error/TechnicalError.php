<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Error;

use RuntimeException;

/** A failure that prevented analysis from producing a trustworthy result. */
class TechnicalError extends RuntimeException
{
}
