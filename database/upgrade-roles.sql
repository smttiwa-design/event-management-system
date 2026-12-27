ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'user', 'convener', 'head', 'co-head') NOT NULL DEFAULT 'user';
