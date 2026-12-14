<?php

declare(strict_types=1);

include __DIR__ . '/Target.php';
include_once __DIR__ . ('/Target' . '.php');
require __DIR__ . '/Missing.php';
require_once __DIR__ . '/../lib/Target.php';
include __DIR__ . '/../../Escaped.php';
include 'Target.php';
include './Target.php';
include $runtime;
include 'https://example.invalid/component.php';
include __FILE__;
