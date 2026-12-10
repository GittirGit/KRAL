-- KRAL migration 004: transactional outbox for durable queue publication.
CREATE TABLE outbox_messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 event_key VARCHAR(190) NOT NULL,
 task_kind VARCHAR(40) NOT NULL,
 entity_id BIGINT UNSIGNED NOT NULL,
 dedupe_key VARCHAR(190) NOT NULL,
 payload_json JSON NOT NULL,
 payload_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 state VARCHAR(16) NOT NULL DEFAULT 'pending',
 available_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 lease_until DATETIME(6) NULL,
 lease_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 8,
 last_error_code VARCHAR(80) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 delivered_at DATETIME(6) NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_outbox_event_key (event_key),
 UNIQUE KEY uq_outbox_dedupe_key (dedupe_key),
 KEY ix_outbox_claim (state, available_at, lease_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
