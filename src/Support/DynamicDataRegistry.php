<?php

namespace Pageforge\PageBuilder\Support;

use Throwable;

class DynamicDataRegistry
{
    /** @var array<string, array{label: string, resolver: callable}> */
    private array $sources = [];

    public function register(string $key, string $label, callable $resolver): void
    {
        $this->sources[$key] = ['label' => $label, 'resolver' => $resolver];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->sources);
    }

    public function definitions(): array
    {
        $definitions = [];

        foreach ($this->sources as $key => $source) {
            $definitions[] = ['key' => $key, 'label' => $source['label']];
        }

        return $definitions;
    }

    public function resolve(string $key, array $context = []): array
    {
        if (! $this->has($key)) {
            return [];
        }

        try {
            $items = ($this->sources[$key]['resolver'])($context);
        } catch (Throwable) {
            return [];
        }

        return is_array($items) ? array_values($items) : [];
    }
}
