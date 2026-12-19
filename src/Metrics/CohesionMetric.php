<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

enum CohesionMetric: string
{
    case ChidamberKemerer = 'lcom-ck';
    case HendersonSellers = 'lcom-hs';

    public function definition(): MetricDefinition
    {
        return match ($this) {
            self::ChidamberKemerer => new MetricDefinition(
                'cohesion.lcom-ck',
                'LCOM (Chidamber–Kemerer)',
                'Maximum of zero and disjoint method pairs minus pairs sharing a declared instance property.',
                'pairs',
            ),
            self::HendersonSellers => new MetricDefinition(
                'cohesion.lcom-hs',
                'LCOM* (Henderson–Sellers)',
                'Number of methods minus mean methods per instance property, divided by number of methods minus one.',
                'ratio',
            ),
        };
    }

    /** @internal */
    public function measure(MetricSubject $subject): MetricValue
    {
        if ($subject->unavailableReason !== null) {
            return MetricValue::unavailable($subject->unavailableReason);
        }
        if ($subject->scope !== MetricScope::Type || $subject->cohesion === null) {
            return MetricValue::unavailable('LCOM requires a named class or trait subject.');
        }

        return $this->calculate($subject->cohesion);
    }

    public function calculate(CohesionInput $input): MetricValue
    {
        if ($input->issues !== []) {
            return MetricValue::unavailable(implode(' ', $input->issues));
        }
        $methods = array_values($input->methodProperties);
        $methodCount = count($methods);
        $propertyCount = count($input->properties);
        if ($methodCount < 2 || $propertyCount === 0) {
            return MetricValue::unavailable(
                'LCOM requires at least two concrete instance methods and one instance property.',
            );
        }

        if ($this === self::HendersonSellers) {
            $accessCount = array_sum(array_map(count(...), $methods));

            return MetricValue::available(($methodCount - $accessCount / $propertyCount) / ($methodCount - 1.0));
        }

        $disjoint = 0;
        $shared = 0;
        for ($left = 0; $left < $methodCount - 1; $left++) {
            for ($right = $left + 1; $right < $methodCount; $right++) {
                if (array_intersect($methods[$left], $methods[$right]) === []) {
                    $disjoint++;
                } else {
                    $shared++;
                }
            }
        }

        return MetricValue::available(max(0, $disjoint - $shared));
    }
}
