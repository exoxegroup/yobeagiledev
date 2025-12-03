ALTER TABLE users
ADD COLUMN full_name VARCHAR(255) AFTER username,
ADD COLUMN designation VARCHAR(255) AFTER full_name;

CREATE TABLE users_audits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action_type ENUM('Log in', 'Log out', 'Create', 'Modify', 'Delete', 'View'),
    page VARCHAR(100),
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    location VARCHAR(255),
    platform VARCHAR(50),
    log_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);