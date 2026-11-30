<?php
namespace Core;

class DatabaseSessionHandler implements \SessionHandlerInterface
{
    private string $fallbackPath;

    public function __construct()
    {
        $this->fallbackPath = dirname(__DIR__) . '/storage/sessions';
        if (!is_dir($this->fallbackPath)) {
            @mkdir($this->fallbackPath, 0777, true);
        }
    }

    private function getDb(): ?\PDO
    {
        try {
            return Database::getInstance();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private array $readHashes = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        // Optimization 1: If browser sent no session cookie, this is a new session - skip remote DB query
        $sessName = session_name();
        if (empty($_COOKIE[$sessName])) {
            $this->readHashes[$id] = md5('');
            return '';
        }

        // Optimization 2: Fast-path local file check (if written recently within 300s, avoid remote network ping)
        $localData = $this->readFileFallback($id, 300);
        if ($localData !== null) {
            $this->readHashes[$id] = md5((string)$localData);
            return $localData;
        }

        try {
            $db = $this->getDb();
            if ($db) {
                $stmt = $db->prepare("SELECT data FROM sessions WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $result = $stmt->fetchColumn();
                if ($result !== false) {
                    $this->readHashes[$id] = md5((string)$result);
                    $this->writeFileFallback($id, (string)$result);
                    return $result;
                }
            }
        } catch (\Throwable $e) {
            // DB temporarily unreachable
        }

        // Fallback to local file cache even if older
        $fallback = $this->readFileFallback($id, 0);
        $final = $fallback ?? '';
        $this->readHashes[$id] = md5((string)$final);
        return $final;
    }

    public function write(string $id, string $data): bool
    {
        $timestamp = time();
        // Always write to local fallback cache first for instant safety
        $this->writeFileFallback($id, $data);

        // Optimization: If session data is empty, skip remote network write completely
        if (empty($data) || trim($data) === '') {
            return true;
        }

        // Optimization: If session data did not change during this request, skip remote network write
        $currentHash = md5($data);
        if (isset($this->readHashes[$id]) && $this->readHashes[$id] === $currentHash) {
            return true;
        }

        try {
            $db = $this->getDb();
            if ($db) {
                $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                if (!$userId && preg_match('/user_id\|i:(\d+);/', $data, $m)) {
                    $userId = (int)$m[1];
                }

                $stmt = $db->prepare("
                    INSERT INTO sessions (id, user_id, data, timestamp) 
                    VALUES (:id, :user_id, :data, :timestamp)
                    ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), data = VALUES(data), timestamp = VALUES(timestamp)
                ");
                $stmt->execute([
                    'id' => $id,
                    'user_id' => $userId,
                    'data' => $data,
                    'timestamp' => $timestamp
                ]);
                $this->readHashes[$id] = $currentHash;
            }
        } catch (\Throwable $e) {
            // DB write failed (e.g. DNS drop), file fallback already saved data
        }

        // Return true so PHP session_write_close doesn't emit a Warning
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->deleteFileFallback($id);
        try {
            $db = $this->getDb();
            if ($db) {
                $stmt = $db->prepare("DELETE FROM sessions WHERE id = :id");
                $stmt->execute(['id' => $id]);
            }
        } catch (\Throwable $e) {
            // Ignore DB error on destroy
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $db = $this->getDb();
            if ($db) {
                $stmt = $db->prepare("DELETE FROM sessions WHERE timestamp < :time");
                $stmt->execute(['time' => time() - $max_lifetime]);
            }
        } catch (\Throwable $e) {
            // Ignore DB error on gc
        }
        return 1;
    }

    private function readFileFallback(string $id, int $maxAge = 0): ?string
    {
        $file = $this->fallbackPath . '/sess_' . preg_replace('/[^a-zA-Z0-9,-]/', '', $id);
        if (is_file($file)) {
            if ($maxAge > 0 && (time() - filemtime($file)) > $maxAge) {
                return null; // Local copy is older than maxAge
            }
            $content = @file_get_contents($file);
            return $content !== false ? $content : '';
        }
        return null;
    }

    private function writeFileFallback(string $id, string $data): void
    {
        $file = $this->fallbackPath . '/sess_' . preg_replace('/[^a-zA-Z0-9,-]/', '', $id);
        @file_put_contents($file, $data, LOCK_EX);
    }

    private function deleteFileFallback(string $id): void
    {
        $file = $this->fallbackPath . '/sess_' . preg_replace('/[^a-zA-Z0-9,-]/', '', $id);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
