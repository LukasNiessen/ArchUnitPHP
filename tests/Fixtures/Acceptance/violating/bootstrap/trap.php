<?php

declare(strict_types=1);

// Composer files autoload must never run during static architecture analysis.
throw new RuntimeException('The acceptance fixture was executed.');
