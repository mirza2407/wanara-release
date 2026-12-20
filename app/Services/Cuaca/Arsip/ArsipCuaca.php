<?php

declare(strict_types=1);

namespace App\Services\Cuaca\Arsip;

use App\Services\Cuaca\KontrakCuaca;
use App\Services\Cuaca\ValidatorInputCuaca;
use DateTimeImmutable;
use InvalidArgumentException;
use JsonException;
use PDO;
use Psr\Clock\ClockInterface;
use RuntimeException;
use Throwable;

/** Dedicated SQLite connection. The default Laravel database is never resolved. */
final readonly class ArsipCuaca
{
    public ValidatorInputCuaca $validator;

    private array $registry;

    public function __construct(private PDO $db, public ClockInterface $clock)
    {
        $root = dirname(__DIR__, 4);
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            throw new InvalidArgumentException('Dedicated SQLite required.');
        }
        $file = $db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file'];
        $private = realpath($root.'/storage/app/private');
        $fixture = $file !== '' && preg_match('/^latihan-[0-9a-f]{32}\.sqlite$/D', basename($file))
            && function_exists('app') && app()->environment('testing') && config('app.env') === 'testing';
        if ($file !== '' && (! $private || is_link($file)
            || $private !== $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private'
            || realpath($file) !== $private.DIRECTORY_SEPARATOR.($fixture ? basename($file) : 'wanara-weather.sqlite'))) {
            throw new InvalidArgumentException('Unexpected SQLite path.');
        }
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA foreign_keys=ON; PRAGMA recursive_triggers=ON; PRAGMA busy_timeout=3000');
        $this->registry = require $root.'/config/desa.php';
        $this->validator = new ValidatorInputCuaca($this->registry);
    }

    /** Explicit additive migration, deliberately outside the application migration path. */
    public function migrasi(): void
    {
        $this->transaction(function () {
            $version = (int) $this->db->query('PRAGMA user_version')->fetchColumn();
            if ($version === 1) {
                return;
            }
            if ($version !== 0 || $this->db->query('SELECT COUNT(*) FROM sqlite_master')->fetchColumn() > 0) {
                throw new RuntimeException('Not an empty weather archive.');
            }
            $this->db->exec(file_get_contents(dirname(__DIR__, 4).'/database/migrations/arsip_cuaca/001_weather_archive.sql'));
            foreach (['content', 'versions', 'snapshots', 'attempts', 'calculations', 'replays'] as $name) {
                foreach (['UPDATE', 'DELETE'] as $operation) {
                    $this->db->exec("CREATE TRIGGER wx_{$name}_{$operation} BEFORE $operation ON wx_$name
                        BEGIN SELECT RAISE(ABORT, 'append only'); END");
                }
            }
            $this->db->exec('PRAGMA user_version=1');
        });
    }

    /** Reserve a writer before reading uniqueness keys or selecting candidates. */
    public function transaction(callable $work): mixed
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $this->db->exec('COMMIT');

            return $result;
        } catch (Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    private function one(string $sql, array $params): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function write(string $sql, array $params): void
    {
        $this->db->prepare($sql)->execute($params);
    }

    public function now(): string
    {
        return DokumenCuaca::utc($this->clock->now());
    }

    public function tangkap(KontrakCuaca $contract, AdaptorCuaca $adapter, string $attempt): array
    {
        DokumenCuaca::id($attempt);
        $policy = DokumenCuaca::policy($contract);
        $window = DokumenCuaca::window($contract);
        try {
            $response = $adapter->ambil($contract);
        } catch (Throwable) {
            // Never persist upstream exception messages, headers or credential-bearing URLs.
            $response = null;
        }
        $retrieved = $this->now();
        $status = 'source_unavailable';
        $snapshot = null;
        if ($response !== null) {
            try {
                $input = DokumenCuaca::normalize($response, $contract, $this->registry);
                $version = $input['version_id'];
                $input['retrieved_at'] = $retrieved;
                // Run the structural checks before recording validation completion.
                $this->validator->periksaDependensi($contract, $version, $input);
                $input['validated_at'] = $this->now();
                $input['ready_at'] = $this->now();
                $checked = $this->validator->periksaDependensi($contract, $version, $input);
                $status = self::status($checked);
                $snapshot = [
                    'id' => bin2hex(random_bytes(16)), 'policy' => $policy,
                    'source_parameters' => ['timezone' => KontrakCuaca::ZONE, 'start_date' => $contract->firstDate,
                        'end_date' => $contract->lastDate, 'model' => $contract->model],
                    'sha256' => $response['sha256'], 'corrects' => $response['corrects'] ?? null,
                    'input' => $input, 'validation' => $checked['product'],
                ];
            } catch (InvalidArgumentException|JsonException $e) {
                $status = $e->getMessage() === 'payload_hash_mismatch' ? 'payload_hash_mismatch' : 'invalid';
            }
        }
        $contentHash = is_string($response['body'] ?? null) ? hash('sha256', $response['body']) : null;
        $signature = DokumenCuaca::hash([$policy, $contentHash, $status === 'payload_hash_mismatch',
            $snapshot ? self::definition($snapshot) : $status]);

        return $this->transaction(function () use ($attempt, $window, $signature, $status, $snapshot, $contract, $response, $retrieved, $contentHash) {
            $old = $this->one('SELECT * FROM wx_attempts WHERE id=?', [$attempt]);
            if ($old) {
                if ($old['request_sha'] !== $signature) {
                    throw new RuntimeException('Idempotency key collision.');
                }

                return $old;
            }
            $version = $snapshot['input']['version_id'] ?? null;
            $recorded = $snapshot['input']['ready_at'] ?? $retrieved;
            if ($snapshot) {
                $failure = $this->append($contract, $snapshot, $response['body']);
                if ($failure !== null) {
                    $status = $failure;
                    $snapshot = null;
                }
            }
            $this->write('INSERT INTO wx_attempts VALUES (?,?,?,?,?,?,?,?)',
                [$attempt, $window, $signature, $recorded, $status, $snapshot['id'] ?? null, $version, $contentHash]);

            return $this->one('SELECT * FROM wx_attempts WHERE id=?', [$attempt]);
        });
    }

    public static function status(array $checked): string
    {
        $report = $checked['product'];
        if ($report['availability_status'] !== 'available') {
            return match ($report['availability_status']) {
                'late', 'source_unavailable' => $report['availability_status'],
                default => 'invalid',
            };
        }
        if ($report['freshness_status'] !== 'fresh') {
            return $report['freshness_status'];
        }
        foreach ($checked['dependencies'] as $day) {
            if (isset($day['values']['precipitation_sum'])) {
                return $report['eligible_for_calculation'] ? 'fresh' : 'partial';
            }
        }

        return 'invalid';
    }

    private static function definition(array $snapshot): string
    {
        $source = $snapshot['input'];
        unset($source['retrieved_at'], $source['validated_at'], $source['ready_at']);

        return DokumenCuaca::hash([$snapshot['sha256'], $snapshot['corrects'], $source]);
    }

    private function append(KontrakCuaca $contract, array $snapshot, string $body): ?string
    {
        $input = $snapshot['input'];
        $product = DokumenCuaca::product($contract);
        $window = DokumenCuaca::window($contract);
        $version = $input['version_id'];
        $hash = $snapshot['sha256'];
        $definition = self::definition($snapshot);
        $corrects = $snapshot['corrects'];
        $lookup = 'SELECT * FROM wx_versions WHERE product=? AND version=?';
        $previous = $this->one($lookup, [$product, $version]);
        if ($previous && $previous['definition_sha'] !== $definition) {
            return 'version_collision';
        }
        $published = $snapshot['validation']['timestamps']['published_at'] ?? null;
        $published = $published ? DokumenCuaca::utc(new DateTimeImmutable($published)) : null;
        if ($corrects !== null) {
            $parent = $this->one($lookup, [$product, $corrects]);
            if (! $parent || $parent['window_key'] !== $window || ! $published || ! $parent['published_at']
                || $published <= $parent['published_at']) {
                return 'invalid_correction';
            }
        }
        $this->write('INSERT INTO wx_content VALUES (?,?) ON CONFLICT(sha256) DO NOTHING', [$hash, $body]);
        if ($this->one('SELECT body FROM wx_content WHERE sha256=?', [$hash])['body'] !== $body) {
            throw new RuntimeException('Stored content mismatch.');
        }
        if (! $previous) {
            $this->write('INSERT INTO wx_versions VALUES (?,?,?,?,?,?,?)',
                [$product, $version, $window, $hash, $definition, $corrects, $published]);
        }
        $this->write('INSERT INTO wx_snapshots VALUES (?,?,?,?,?)',
            [$snapshot['id'], $product, $version, DokumenCuaca::json($snapshot), DokumenCuaca::hash($snapshot)]);

        return null;
    }

    public function snapshot(string $id): array
    {
        $row = $this->one('SELECT s.*, v.definition_sha, v.content_sha, v.corrects, v.window_key, c.body
            FROM wx_snapshots s JOIN wx_versions v USING(product,version)
            JOIN wx_content c ON c.sha256=v.content_sha WHERE s.id=?', [$id]);
        $doc = self::verify($row, $id);
        $contract = new KontrakCuaca(...$doc['policy']);
        if ($row['product'] !== DokumenCuaca::product($contract) || $row['window_key'] !== DokumenCuaca::window($contract)
            || $row['version'] !== $doc['input']['version_id'] || $row['corrects'] !== $doc['corrects']
            || $row['definition_sha'] !== self::definition($doc) || $row['content_sha'] !== $doc['sha256']
            || hash('sha256', $row['body']) !== $doc['sha256']) {
            throw new RuntimeException('Snapshot integrity failure.');
        }

        return $doc;
    }

    private static function verify(?array $row, string $id): array
    {
        if (! $row || hash('sha256', $row['document']) !== $row['sha256']) {
            throw new RuntimeException('Missing or corrupt audit record.');
        }
        $doc = json_decode($row['document'], true, 64, JSON_THROW_ON_ERROR);
        if ($doc['id'] !== $id) {
            throw new RuntimeException('Mismatched audit identifier.');
        }

        return $doc;
    }

    public function riwayat(KontrakCuaca $contract): array
    {
        $query = $this->db->prepare('SELECT * FROM wx_attempts WHERE window_key=? ORDER BY recorded_at,id');
        $query->execute([DokumenCuaca::window($contract)]);

        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function catat(array $calculation): void
    {
        $this->write('INSERT INTO wx_calculations VALUES (?,?,?)', [$calculation['id'],
            DokumenCuaca::json($calculation), DokumenCuaca::hash($calculation)]);
    }

    public function kalkulasi(string $id): array
    {
        return self::verify($this->one('SELECT * FROM wx_calculations WHERE id=?', [$id]), $id);
    }

    public function catatReplay(string $id, string $time, string $hash): void
    {
        $this->write('INSERT INTO wx_replays VALUES (?,?,?,?)', [bin2hex(random_bytes(16)), $id, $time, $hash]);
    }
}
