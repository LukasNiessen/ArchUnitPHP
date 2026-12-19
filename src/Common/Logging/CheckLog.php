<?php

declare(strict_types=1);

namespace ArchUnitPHP\Common\Logging;

use ArchUnitPHP\Common\Error\TechnicalError;
use ArchUnitPHP\Common\FluentApi\CheckOptions;
use Throwable;

/** @internal Explicit logging scoped to the options of one terminal operation. */
final class CheckLog
{
    /** @param array<string, bool|int|string|null> $context */
    public static function write(?CheckOptions $options, LogEvent $event, array $context = []): void
    {
        if (
            $options === null || $options->logger === null
            || $event->level()->value < $options->minimumLogLevel->value
        ) {
            return;
        }
        $logger = $options->logger;
        $context['level'] = strtolower($event->level()->name);
        if ($options->correlationId !== null) {
            $context['correlationId'] = $options->correlationId;
        }
        try {
            $logger->log($event->value, $context);
        } catch (Throwable $error) {
            throw new TechnicalError('The check logger failed.', previous: $error);
        }
    }

    /**
     * @template T
     * @param callable(CheckOptions): T $evaluate
     * @return T
     */
    public static function run(?CheckOptions $options, string $operation, callable $evaluate): mixed
    {
        $options ??= new CheckOptions();
        self::write($options, LogEvent::CheckStarted, ['operation' => $operation]);
        try {
            $result = $evaluate($options);
        } catch (Throwable $error) {
            $type = $error::class;
            if (str_contains($type, '@anonymous')) {
                $type = Throwable::class;
            }
            try {
                self::write($options, LogEvent::CheckFailed, ['operation' => $operation, 'error' => $type]);
            } catch (Throwable) {
                // Preserve the original operation failure if the user-supplied sink also fails.
            }
            throw $error;
        }
        self::write($options, LogEvent::CheckCompleted, [
            'operation' => $operation,
            'results' => is_array($result) ? count($result) : null,
        ]);

        return $result;
    }
}
