<?php

namespace App\Console\Commands;

use App\Services\Photos\ExifGpsReader;
use App\Services\Photos\PerceptualHasher;
use App\Services\Photos\PhotoProcessor;
use App\Support\Geo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class EvaluateDuplicateDetection extends Command
{
    protected $signature = 'nagar:evaluate-duplicates
        {path : Folder with one sub-folder per physical pothole}
        {--algorithms=difference,perceptual : Hash algorithms to compare, comma-separated}
        {--max-threshold=24 : Highest Hamming threshold to test}
        {--radius= : Radius in metres for the hash + location test (default: config value)}
        {--output= : Folder for the CSV results (default: storage/app/private/evaluation-results)}';

    protected $description = 'Measure duplicate-detection accuracy (precision, recall, F1) on labelled pothole photos';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function handle(PerceptualHasher $hasher, ExifGpsReader $exif, PhotoProcessor $photos): int
    {
        $root = rtrim((string) $this->argument('path'), '/\\');

        if (! is_dir($root)) {
            $this->components->error("Folder not found: {$root}");

            return self::FAILURE;
        }

        $algorithms = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('algorithms')))));

        foreach ($algorithms as $algorithm) {
            if (! in_array($algorithm, PerceptualHasher::ALGORITHMS, true)) {
                $this->components->error("Unknown algorithm [{$algorithm}]. Use: ".implode(', ', PerceptualHasher::ALGORITHMS));

                return self::FAILURE;
            }
        }

        $maxThreshold = max(0, (int) $this->option('max-threshold'));
        $radius = (float) ($this->option('radius') ?: config('nagar.duplicate.radius_meters'));
        $outputDir = (string) ($this->option('output') ?: storage_path('app/private/evaluation-results'));
        File::ensureDirectoryExists($outputDir);

        // 1) Collect photos. The folder name is the label: same folder = same pothole.
        $files = [];
        foreach (File::directories($root) as $directory) {
            foreach (File::files($directory) as $file) {
                if (in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                    $files[] = ['label' => basename($directory), 'path' => $file->getPathname(),
                        'name' => basename($directory).'/'.$file->getFilename()];
                }
            }
        }

        if (count($files) < 2) {
            $this->components->error('Need at least two photos in sub-folders of '.$root);

            return self::FAILURE;
        }

        // 2) Same pipeline as the app: GPS from the original, hash of the clean display copy.
        $this->components->info('Hashing '.count($files).' photos…');
        $tempFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nagar-eval-'.getmypid().'.jpg';
        $images = [];
        $bar = $this->output->createProgressBar(count($files));

        foreach ($files as $file) {
            try {
                $file['gps'] = $exif->read($file['path']);
                $photos->makeDisplayCopy($file['path'], $tempFile);
                foreach ($algorithms as $algorithm) {
                    $file['hash'][$algorithm] = $hasher->hash($tempFile, $algorithm);
                }
                $images[] = $file;
            } catch (Throwable $exception) {
                $this->newLine();
                $this->components->warn("Skipped {$file['name']}: {$exception->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        @unlink($tempFile);

        // 3) Compare every pair of photos.
        $pairs = [];
        $count = count($images);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $images[$i];
                $b = $images[$j];

                $pair = [
                    'a' => $a['name'],
                    'b' => $b['name'],
                    'same' => $a['label'] === $b['label'],
                    'meters' => ($a['gps'] && $b['gps'])
                        ? Geo::distanceMeters($a['gps']['latitude'], $a['gps']['longitude'], $b['gps']['latitude'], $b['gps']['longitude'])
                        : null,
                ];

                foreach ($algorithms as $algorithm) {
                    $pair[$algorithm] = PerceptualHasher::distance($a['hash'][$algorithm], $b['hash'][$algorithm]);
                }

                $pairs[] = $pair;
            }
        }

        $positives = count(array_filter($pairs, fn (array $pair) => $pair['same']));
        $withGps = array_values(array_filter($pairs, fn (array $pair) => $pair['meters'] !== null));

        $this->line(sprintf(
            'Pairs: %d total, %d same-pothole, %d different. Pairs where both photos have GPS: %d.',
            count($pairs), $positives, count($pairs) - $positives, count($withGps),
        ));

        if ($positives === 0) {
            $this->components->warn('No folder has two or more photos, so recall cannot be measured.');
        }

        // 4) Try every threshold, for each algorithm and test.
        $tests = ['hash only (all pairs)' => $pairs];
        if ($withGps !== []) {
            $tests['hash only (GPS pairs)'] = $withGps;
            $tests["hash + {$radius} m radius (GPS pairs)"] = $withGps;
        }

        $rows = [];
        foreach ($algorithms as $algorithm) {
            foreach ($tests as $test => $set) {
                $useRadius = str_contains($test, 'radius');

                for ($threshold = 0; $threshold <= $maxThreshold; $threshold++) {
                    $tp = $fp = $fn = $tn = 0;

                    foreach ($set as $pair) {
                        $predicted = $pair[$algorithm] <= $threshold && (! $useRadius || $pair['meters'] <= $radius);

                        if ($predicted && $pair['same']) {
                            $tp++;
                        } elseif ($predicted) {
                            $fp++;
                        } elseif ($pair['same']) {
                            $fn++;
                        } else {
                            $tn++;
                        }
                    }

                    $precision = ($tp + $fp) > 0 ? $tp / ($tp + $fp) : 0.0;
                    $recall = ($tp + $fn) > 0 ? $tp / ($tp + $fn) : 0.0;
                    $f1 = ($precision + $recall) > 0 ? 2 * $precision * $recall / ($precision + $recall) : 0.0;

                    $rows[] = compact('algorithm', 'test', 'threshold', 'tp', 'fp', 'fn', 'tn', 'precision', 'recall', 'f1')
                        + ['pairs' => count($set)];
                }
            }
        }

        // 5) Save CSVs for the report (open them in Excel).
        $this->writeCsv("{$outputDir}/pairs.csv",
            array_merge(['photo_a', 'photo_b', 'same_pothole', 'meters_apart'], array_map(fn ($a) => "hamming_{$a}", $algorithms)),
            array_map(fn (array $p) => array_merge(
                [$p['a'], $p['b'], $p['same'] ? 'yes' : 'no', $p['meters'] === null ? '' : round($p['meters'], 1)],
                array_map(fn ($a) => $p[$a], $algorithms),
            ), $pairs));

        $this->writeCsv("{$outputDir}/thresholds.csv",
            ['algorithm', 'test', 'threshold', 'pairs', 'tp', 'fp', 'fn', 'tn', 'precision', 'recall', 'f1'],
            array_map(fn (array $r) => [
                $r['algorithm'], $r['test'], $r['threshold'], $r['pairs'], $r['tp'], $r['fp'], $r['fn'], $r['tn'],
                round($r['precision'], 4), round($r['recall'], 4), round($r['f1'], 4),
            ], $rows));

        // 6) Best threshold (highest F1; lowest threshold wins a tie) for each algorithm + test.
        $best = collect($rows)
            ->groupBy(fn (array $r) => $r['algorithm'].'|'.$r['test'])
            ->map(fn ($group) => $group->sortBy([['f1', 'desc'], ['threshold', 'asc']])->first())
            ->values();

        $this->table(
            ['Algorithm', 'Test', 'Pairs', 'Best threshold', 'Precision', 'Recall', 'F1'],
            $best->map(fn (array $r) => [
                $r['algorithm'], $r['test'], $r['pairs'], $r['threshold'],
                number_format($r['precision'] * 100, 1).'%', number_format($r['recall'] * 100, 1).'%', number_format($r['f1'], 3),
            ])->all(),
        );

        $this->components->info("CSV files written to {$outputDir}");
        $this->line('Put the best threshold for the algorithm you choose into .env as NAGAR_DUPLICATE_THRESHOLD.');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $header
     * @param  list<list<mixed>>  $rows
     */
    private function writeCsv(string $path, array $header, array $rows): void
    {
        $handle = fopen($path, 'w');
        fputcsv($handle, $header, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }

        fclose($handle);
    }
}
