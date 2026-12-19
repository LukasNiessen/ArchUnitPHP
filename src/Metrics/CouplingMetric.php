<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

use ArchUnitPHP\Common\Error\UserError;

enum CouplingMetric: string
{
    case AfferentCoupling = 'afferent-coupling';
    case EfferentCoupling = 'efferent-coupling';
    case Instability = 'instability';
    case Abstractness = 'abstractness';
    case Distance = 'distance';
    case ZoneOfPainDistance = 'zone-of-pain-distance';
    case ZoneOfUselessnessDistance = 'zone-of-uselessness-distance';

    public function definition(): MetricDefinition
    {
        [$label, $description, $unit] = match ($this) {
            self::AfferentCoupling => [
                'Afferent coupling', 'Distinct graph nodes that depend on the subject.', 'count',
            ],
            self::EfferentCoupling => ['Efferent coupling', 'Distinct graph nodes the subject depends on.', 'count'],
            self::Instability => ['Instability', 'Efferent divided by total afferent and efferent coupling.', 'ratio'],
            self::Abstractness => [
                'Abstractness', 'Abstract classes and interfaces divided by named classes and interfaces.', 'ratio',
            ],
            self::Distance => [
                'Distance', 'Absolute normalized distance from the abstractness-instability line.', 'ratio',
            ],
            self::ZoneOfPainDistance => ['Zone of pain distance', 'Distance below the main sequence.', 'ratio'],
            self::ZoneOfUselessnessDistance => [
                'Zone of uselessness distance', 'Distance above the main sequence.', 'ratio',
            ],
        };

        return new MetricDefinition('coupling.' . $this->value, $label, $description, $unit);
    }

    /** @internal */
    public function measure(MetricSubject $subject): MetricValue
    {
        if ($subject->coupling === null) {
            return MetricValue::unavailable('Select an explicit file, namespace, package, or slice graph scope.');
        }

        $abstractness = null;
        if (in_array($subject->scope, [MetricScope::NamespaceNode, MetricScope::Package, MetricScope::Slice], true)) {
            $interfaces = $subject->count(StructuralMetric::InterfaceCount);
            $types = $interfaces + $subject->count(StructuralMetric::ClassCount);
            $abstract = $interfaces + $subject->count(StructuralMetric::AbstractClassCount);
            $abstractness = $types === 0 ? MetricValue::unavailable('No classes or interfaces occur in the scope.')
                : MetricValue::available($abstract / (float) $types);
        }

        return $this->calculate($subject->coupling, $abstractness);
    }

    public function calculate(CouplingInput $input, ?MetricValue $abstractness = null): MetricValue
    {
        $abstractnessValue = $abstractness->value ?? null;
        if ($abstractnessValue !== null && ($abstractnessValue < 0 || $abstractnessValue > 1)) {
            throw new UserError('Abstractness must lie between zero and one.');
        }
        if ($this === self::Abstractness) {
            return $abstractness ?? MetricValue::unavailable('Abstractness requires a namespace, package, or slice.');
        }
        $ca = $input->incomingComplete || $input->allowPartial ? MetricValue::available(count($input->incoming))
            : MetricValue::unavailable('Potential incoming dependencies are incomplete in the selected graph.');
        $ce = $input->outgoingComplete || $input->allowPartial ? MetricValue::available(count($input->outgoing))
            : MetricValue::unavailable('Potential outgoing dependencies are incomplete for the subject.');
        if ($this === self::AfferentCoupling) {
            return $ca;
        }
        if ($this === self::EfferentCoupling) {
            return $ce;
        }
        if ($ca->value === null) {
            return $ca;
        }
        if ($ce->value === null) {
            return $ce;
        }
        $total = $ca->value + $ce->value;
        if ($total === 0) {
            return MetricValue::unavailable('Instability is undefined for an isolated graph node.');
        }
        $instability = $ce->value / (float) $total;
        if ($this === self::Instability) {
            return MetricValue::available($instability);
        }
        if ($abstractness === null || $abstractness->value === null) {
            return $abstractness ?? MetricValue::unavailable('Distance requires a defined abstractness.');
        }

        $offset = $abstractness->value + $instability - 1.0;

        return MetricValue::available(match ($this) {
            self::ZoneOfPainDistance => max(0.0, -$offset),
            self::ZoneOfUselessnessDistance => max(0.0, $offset),
            default => abs($offset),
        });
    }
}
