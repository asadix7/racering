<?php

namespace Tests\Support;

/**
 * Compare data with a committed baseline in tests/__snapshots__/.
 *
 * A difference writes "<name>.json.new" and fails; nothing is overwritten.
 * UPDATE_SNAPSHOTS=1 (or `bin/impact accept`) makes the new output the baseline.
 * A missing baseline is created on the first run.
 *
 * Callers must strip volatile values (ids, timestamps, tokens, hashes) first.
 */
trait Snapshot
{
    /** @param string[] $features feature IDs from docs/feature-catalog.md */
    protected function assertMatchesSnapshot(string $name, array $data, array $features = []): void
    {
        $file = base_path("tests/__snapshots__/{$name}.json");
        $actual = json_encode(
            ['features' => $features, 'data' => $this->sortKeys($data)],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ) . "\n";

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }

        if (!is_file($file) || getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents($file, $actual);
            @unlink("{$file}.new");
            $this->addToAssertionCount(1);

            return;
        }

        if (file_get_contents($file) === $actual) {
            @unlink("{$file}.new");
            $this->addToAssertionCount(1);

            return;
        }

        file_put_contents("{$file}.new", $actual);
        $this->assertSame(
            file_get_contents($file),
            $actual,
            "Snapshot \"{$name}\" changed [" . implode(', ', $features) . "]. Review {$name}.json.new."
        );
    }

    private function sortKeys(array $data): array
    {
        if (!array_is_list($data)) {
            ksort($data);
        }

        return array_map(fn ($value) => is_array($value) ? $this->sortKeys($value) : $value, $data);
    }
}
