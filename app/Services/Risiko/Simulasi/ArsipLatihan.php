<?php

declare(strict_types=1);

namespace App\Services\Risiko\Simulasi;

use App\Services\Cuaca\Arsip\AdaptorCuaca;
use App\Services\Cuaca\Arsip\ArsipCuaca;
use App\Services\Cuaca\Arsip\DokumenCuaca;
use App\Services\Cuaca\KontrakCuaca;
use PDO;
use Psr\Clock\ClockInterface;
use RuntimeException;

final readonly class ArsipLatihan
{
    public ArsipCuaca $archive;

    private PDO $db;

    public static function path(string $key): string
    {
        abort_unless(app()->environment('testing') && config('app.env') === 'testing'
            && preg_match('/^[a-f0-9]{32}$/D', $key), 403);
        $root = storage_path('app/private');
        abort_unless(realpath($root) === realpath(base_path()).DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private', 403);

        return $root.DIRECTORY_SEPARATOR."latihan-$key.sqlite";
    }

    public function __construct(public string $key, ClockInterface $clock, bool $create = false)
    {
        $path = self::path($key);
        if ($create) {
            $handle = @fopen($path, 'xb');
            if (! $handle) {
                throw new RuntimeException('Archive already exists or is inaccessible.');
            }
            fclose($handle);
        }
        if (! is_file($path) || is_link($path) || realpath($path) !== self::pathCanonical($key)) {
            throw new RuntimeException('Private exercise archive unavailable.');
        }
        $this->db = new PDO('sqlite:'.$path);
        $this->db->exec('PRAGMA synchronous=FULL');
        $this->archive = new ArsipCuaca($this->db, $clock);
        if ($create) {
            $this->archive->migrasi();
            $this->archive->transaction(function () {
                $this->db->exec('CREATE TABLE wx_visibility (
                    snapshot_id TEXT PRIMARY KEY REFERENCES wx_snapshots(id), document_sha TEXT NOT NULL,
                    observed_at TEXT NOT NULL, wall_time TEXT NOT NULL
                ); CREATE TABLE wx_probes (
                    id TEXT PRIMARY KEY, body TEXT NOT NULL, body_sha TEXT NOT NULL,
                    normalized TEXT NOT NULL, normalized_sha TEXT NOT NULL, retrieved_at TEXT NOT NULL
                )');
                foreach (['wx_visibility', 'wx_probes'] as $table) {
                    foreach (['UPDATE', 'DELETE'] as $op) {
                        $this->db->exec("CREATE TRIGGER {$table}_{$op} BEFORE $op ON $table
                            BEGIN SELECT RAISE(ABORT, 'append only'); END");
                    }
                }
            });
        }
    }

    private static function pathCanonical(string $key): string
    {
        return realpath(storage_path('app/private')).DIRECTORY_SEPARATOR."latihan-$key.sqlite";
    }

    /** A separate connection must read and verify the committed snapshot. */
    public function capture(KontrakCuaca $contract, AdaptorCuaca $adapter, string $attempt): array
    {
        $event = $this->archive->tangkap($contract, $adapter, $attempt);
        if ($event['snapshot_id'] !== null) {
            $reader = new self($this->key, $this->archive->clock);
            $doc = $reader->archive->snapshot($event['snapshot_id']);
            $this->db->prepare('INSERT INTO wx_visibility VALUES (?,?,?,?) ON CONFLICT(snapshot_id) DO NOTHING')
                ->execute([$doc['id'], DokumenCuaca::hash($doc), $reader->archive->now(), gmdate(DATE_ATOM)]);
        }

        return $event;
    }

    public function visible(array $pin, KontrakCuaca $contract): bool
    {
        $query = $this->db->prepare('SELECT observed_at FROM wx_visibility WHERE snapshot_id=? AND document_sha=?');
        $query->execute([$pin['snapshot_id'], $pin['snapshot_sha256']]);
        $at = $query->fetchColumn();

        return $at !== false && $at >= $this->archive->snapshot($pin['snapshot_id'])['input']['ready_at']
            && $at <= DokumenCuaca::utc($contract->cutoff);
    }

    public function probe(OpenMeteoFixture $fixture): array
    {
        $result = $fixture->inspect($this->archive->clock);
        $this->db->prepare('INSERT INTO wx_probes VALUES (?,?,?,?,?,?)')->execute([
            $result['local_version'], $result['body'], $result['sha256'], DokumenCuaca::json($result['normalized']),
            $result['normalized_sha256'], $result['retrieved_at'],
        ]);

        return $result;
    }
}
