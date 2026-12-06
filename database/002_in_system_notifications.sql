CREATE TABLE IF NOT EXISTS notifications (
    notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    borrowing_id INT NOT NULL,
    notification_type ENUM('BORROWED', 'RETURNED', 'DUE_REMINDER', 'OVERDUE') NOT NULL,
    title VARCHAR(100) NOT NULL,
    message VARCHAR(600) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL COMMENT 'UTC',
    read_at DATETIME NULL COMMENT 'UTC',
    PRIMARY KEY (notification_id),
    UNIQUE KEY uq_notification_event (borrowing_id, notification_type),
    KEY idx_notification_history (user_id, created_at, notification_id),
    KEY idx_notification_unread (user_id, is_read),
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_borrowing FOREIGN KEY (borrowing_id) REFERENCES borrowings (borrowing_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
