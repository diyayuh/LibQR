CREATE TABLE IF NOT EXISTS loan_email_notifications (
    notification_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    borrowing_id INT NOT NULL,
    notification_type ENUM('DUE_REMINDER', 'OVERDUE') NOT NULL,
    recipient_email VARCHAR(150) NOT NULL,
    student_name VARCHAR(201) NOT NULL,
    book_title VARCHAR(255) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at DATETIME NULL,
    status ENUM('SENDING', 'SENT', 'FAILED', 'UNCONFIRMED') NOT NULL,
    error_message VARCHAR(255) NULL,
    delivery_guard TINYINT GENERATED ALWAYS AS (
        CASE WHEN status = 'FAILED' THEN NULL ELSE 1 END
    ) STORED,
    PRIMARY KEY (notification_id),
    UNIQUE KEY uq_loan_notification_delivery (borrowing_id, notification_type, delivery_guard),
    KEY idx_loan_notification_retry (borrowing_id, notification_type, status, attempted_at),
    CONSTRAINT fk_loan_email_notification_borrowing FOREIGN KEY (borrowing_id)
        REFERENCES borrowings (borrowing_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
