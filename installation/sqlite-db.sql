CREATE TABLE IF NOT EXISTS users (
	user_id TEXT PRIMARY KEY,
	quota INTEGER DEFAULT 0,
	max_quota INTEGER,
	message_time INTEGER DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS backups (
	backup_id TEXT PRIMARY KEY,
	user_id TEXT REFERENCES users(user_id) ON DELETE CASCADE,
	ssh_key TEXT NOT NULL,
	ssh_user TEXT NOT NULL,
	name TEXT,
	comment TEXT,
	system TEXT,
	status INTEGER DEFAULT 0,
	UNIQUE (ssh_key,ssh_user)
);

CREATE INDEX IF NOT EXISTS ownership ON backups(user_id);

CREATE TABLE IF NOT EXISTS ips (
	ip TEXT,
	type INTEGER DEFAULT 0,
	backup_id TEXT REFERENCES backups(backup_id) ON DELETE CASCADE,
	used INTEGER DEFAULT 0,
	PRIMARY KEY (ip, backup_id),
);

CREATE INDEX IF NOT EXISTS account ON ips(backup_id);
