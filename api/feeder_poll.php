<?php
require_once __DIR__ . '/config.php';
require_api_key();

try {
    $pdo->beginTransaction();

    $schedules = $pdo->query(
        "SELECT id, feed_time
         FROM feeder_schedules
         WHERE is_enabled = 1
           AND feed_time <= CURTIME()
           AND (last_triggered_date IS NULL OR last_triggered_date < CURDATE())
         ORDER BY feed_time
         FOR UPDATE"
    )->fetchAll();

    foreach ($schedules as $schedule) {
        $scheduledAt = new DateTime(date('Y-m-d') . ' ' . $schedule['feed_time']);
        $secondsLate = max(0, time() - $scheduledAt->getTimestamp());

        $status = $secondsLate <= 600 ? 'pending' : 'expired';
        $insert = $pdo->prepare(
            'INSERT INTO feeder_commands (source, schedule_id, status)
             VALUES (\'schedule\', ?, ?)'
        );
        $insert->execute(array((int) $schedule['id'], $status));

        $update = $pdo->prepare(
            'UPDATE feeder_schedules SET last_triggered_date = CURDATE() WHERE id = ?'
        );
        $update->execute(array((int) $schedule['id']));
    }

    // Prevent commands from staying active forever when the feeder is offline.
    $pdo->exec(
        "UPDATE feeder_commands
         SET status = 'expired'
         WHERE (status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))
            OR (status = 'sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE))"
    );

    $command = $pdo->query(
        "SELECT id
         FROM feeder_commands
         WHERE status = 'pending'
         ORDER BY created_at, id
         LIMIT 1
         FOR UPDATE"
    )->fetch();

    if (!$command) {
        $pdo->commit();
        header('Content-Type: text/plain; charset=utf-8');
        exit('NONE');
    }

    $markSent = $pdo->prepare(
        "UPDATE feeder_commands SET status = 'sent', sent_at = NOW() WHERE id = ? AND status = 'pending'"
    );
    $markSent->execute(array((int) $command['id']));
    $pdo->commit();

    header('Content-Type: text/plain; charset=utf-8');
    echo 'FEED,' . (int) $command['id'];
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    exit('Server error');
}
