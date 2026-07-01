<?php
declare(strict_types=1);

final class Constraint
{
    /**
     * @param array<string, float> $coefficients variable => coefficient
     */
    public function __construct(
        public readonly string $name,
        public readonly array $coefficients,
        public readonly string $operator, // <=, =, >=
        public readonly float $rhs
    ) {
    }

    public function toLpString(): string
    {
        $parts = [];

        foreach ($this->coefficients as $var => $coef) {
            if (abs($coef) < 1e-12) {
                continue;
            }

            $sign = $coef < 0 ? '-' : '+';
            $abs = abs($coef);

            if (empty($parts)) {
                $parts[] = ($coef < 0 ? '- ' : '') . $this->formatNumber($abs) . ' ' . $var;
            } else {
                $parts[] = $sign . ' ' . $this->formatNumber($abs) . ' ' . $var;
            }
        }

        if (empty($parts)) {
            $parts[] = '0';
        }

        return $this->name . ': ' . implode(' ', $parts) . ' ' . $this->operator . ' ' . $this->formatNumber($this->rhs);
    }

    private function formatNumber(float $value): string
    {
        if ((float) (int) $value === $value) {
            return (string) (int) $value;
        }

        return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
    }
}
