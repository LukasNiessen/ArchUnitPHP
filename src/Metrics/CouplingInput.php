<?php

declare(strict_types=1);

namespace ArchUnitPHP\Metrics;

final readonly class CouplingInput
{
    /** @var list<string> */
    public array $incoming;
    /** @var list<string> */
    public array $outgoing;

    /**
     * @param list<string> $incoming
     * @param list<string> $outgoing
     */
    public function __construct(
        array $incoming,
        array $outgoing,
        public bool $incomingComplete = true,
        public bool $outgoingComplete = true,
        public bool $allowPartial = false,
    ) {
        $incoming = array_values(array_unique($incoming));
        $outgoing = array_values(array_unique($outgoing));
        sort($incoming, SORT_STRING);
        sort($outgoing, SORT_STRING);
        $this->incoming = $incoming;
        $this->outgoing = $outgoing;
    }
}
