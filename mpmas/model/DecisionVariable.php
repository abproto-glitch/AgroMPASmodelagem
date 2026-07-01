<?php
declare(strict_types=1);

final class DecisionVariable
{
    public function __construct(
        public readonly string $name,
        public readonly string $type = 'continuous', // continuous | binary | integer
        public readonly float $lowerBound = 0.0,
        public readonly ?float $upperBound = null
    ) {
    }

    public function isBinary(): bool
    {
        return $this->type === 'binary';
    }

    public function isInteger(): bool
    {
        return $this->type === 'integer';
    }
}
