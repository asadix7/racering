<?php

namespace Tests\Surface\Concerns;

/** Turns application output into something that is identical on every run. */
trait DescribesOutput
{
    /** Replace values that change between runs or machines. Seeded uuids (all zeros prefix) stay. */
    protected function stable(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->stable($item), $value);
        }
        if (!is_string($value)) {
            return $value;
        }

        $value = str_replace(array_unique([rtrim((string) config('app.url'), '/'), rtrim(url('/'), '/'), 'http://localhost']), '{url}', $value);
        $value = preg_replace('/\b(?!00000000-)[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\b/i', '{uuid}', $value);
        $value = str_replace(base_path() . '/', '', $value);

        // collapse the indentation of heredoc-style notification texts
        return trim(preg_replace('/\s+/u', ' ', $value));
    }

    /** Keys and types of a decoded JSON value; list items are merged into one item shape. */
    protected function shape(mixed $value): mixed
    {
        if (!is_array($value)) {
            return match (true) {
                is_int($value) => 'int',
                is_float($value) => 'float',
                is_bool($value) => 'bool',
                is_null($value) => 'null',
                default => 'string',
            };
        }
        if ($value === []) {
            return 'empty array';
        }
        if (array_is_list($value)) {
            $item = null;
            foreach ($value as $element) {
                $item = $item === null ? $this->shape($element) : $this->mergeShapes($item, $this->shape($element));
            }

            return ['list of' => $item];
        }

        $shape = [];
        foreach ($value as $key => $element) {
            $shape[$this->stable((string) $key)] = $this->shape($element);
        }
        ksort($shape);

        return $shape;
    }

    private function mergeShapes(mixed $a, mixed $b): mixed
    {
        if ($a === $b) {
            return $a;
        }
        if (is_array($a) && is_array($b)) {
            $merged = [];
            foreach (array_keys($a + $b) as $key) {
                $merged[$key] = match (true) {
                    !array_key_exists($key, $a) => $this->mergeShapes('missing', $b[$key]),
                    !array_key_exists($key, $b) => $this->mergeShapes($a[$key], 'missing'),
                    default => $this->mergeShapes($a[$key], $b[$key]),
                };
            }
            ksort($merged);

            return $merged;
        }

        $parts = [];
        foreach ([$a, $b] as $part) {
            $parts = array_merge($parts, is_array($part) ? [isset($part['list of']) ? 'list' : 'object'] : explode('|', $part));
        }
        $parts = array_unique($parts);
        sort($parts);

        return implode('|', $parts);
    }
}
