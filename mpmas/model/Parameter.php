<?php
declare(strict_types=1);

final class Parameter
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        public readonly string $name,
        public readonly array $values = []
    ) {
    }

    public function get(string ...$keys): float
    {
        $cursor = $this->values;

        foreach ($keys as $key) {
            if (!is_array($cursor) || !array_key_exists($key, $cursor)) {
                throw new InvalidArgumentException(
                    "Parâmetro '{$this->name}' não possui índice [" . implode(', ', $keys) . "]."
                );
            }

            $cursor = $cursor[$key];
        }

        if (!is_numeric($cursor)) {
            throw new InvalidArgumentException(
                "O valor do parâmetro '{$this->name}' não é numérico em [" . implode(', ', $keys) . "]."
            );
        }

        return (float) $cursor;
    }
}
