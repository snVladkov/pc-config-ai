<?php

namespace App\Services;

final readonly class CompatibilityResult
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public bool $isCompatible,
        public array $reasons = [],
    ) {}

    public static function compatible(): self
    {
        return new self(true);
    }

    public static function incompatible(string ...$reasons): self
    {
        return new self(false, array_values($reasons));
    }

    /**
     * Get every reason as one human-readable sentence.
     */
    public function summary(): string
    {
        return implode(' ', $this->reasons);
    }
}
