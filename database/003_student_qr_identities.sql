CREATE TABLE IF NOT EXISTS student_qr_identities (
    user_id INT NOT NULL,
    token_hash BINARY(32) NOT NULL,
    token_ciphertext BINARY(32) NOT NULL,
    token_nonce BINARY(12) NOT NULL,
    token_tag BINARY(16) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_student_qr_token_hash (token_hash),
    CONSTRAINT fk_student_qr_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
