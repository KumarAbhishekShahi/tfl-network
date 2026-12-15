-- CR-0003: materialised graph store
CREATE TABLE IF NOT EXISTS graph_edges (
  from_key VARCHAR(16) NOT NULL,
  to_key VARCHAR(16) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  weight TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (from_key, to_key, kind),
  INDEX idx_ge_to (to_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS graph_cache (
  k VARCHAR(40) NOT NULL PRIMARY KEY,
  sig CHAR(32) NOT NULL,
  payload MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
