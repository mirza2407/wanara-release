-- Dedicated SQLite archive only. Never run on the application connection.
CREATE TABLE wx_content (
    sha256 TEXT PRIMARY KEY NOT NULL,
    body TEXT NOT NULL
);
CREATE TABLE wx_versions (
    product TEXT NOT NULL,
    version TEXT NOT NULL,
    window_key TEXT NOT NULL,
    content_sha TEXT NOT NULL REFERENCES wx_content(sha256),
    definition_sha TEXT NOT NULL,
    corrects TEXT,
    published_at TEXT,
    PRIMARY KEY(product, version),
    FOREIGN KEY(product, corrects) REFERENCES wx_versions(product, version)
);
CREATE TABLE wx_snapshots (
    id TEXT PRIMARY KEY NOT NULL,
    product TEXT NOT NULL,
    version TEXT NOT NULL,
    document TEXT NOT NULL,
    sha256 TEXT NOT NULL,
    FOREIGN KEY(product, version) REFERENCES wx_versions(product, version)
);
CREATE TABLE wx_attempts (
    id TEXT PRIMARY KEY NOT NULL,
    window_key TEXT NOT NULL,
    request_sha TEXT NOT NULL,
    recorded_at TEXT NOT NULL,
    status TEXT NOT NULL,
    snapshot_id TEXT UNIQUE REFERENCES wx_snapshots(id),
    version TEXT,
    content_sha TEXT
);
CREATE INDEX wx_history ON wx_attempts(window_key, recorded_at, id);
CREATE TABLE wx_calculations (
    id TEXT PRIMARY KEY NOT NULL,
    document TEXT NOT NULL,
    sha256 TEXT NOT NULL
);
CREATE TABLE wx_replays (
    id TEXT PRIMARY KEY NOT NULL,
    calculation_id TEXT NOT NULL REFERENCES wx_calculations(id),
    replayed_at TEXT NOT NULL,
    result_sha TEXT NOT NULL
);
