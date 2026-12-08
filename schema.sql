DROP DATABASE IF EXISTS smart_contract_db;
CREATE DATABASE smart_contract_db;
USE smart_contract_db;

CREATE TABLE accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    from_account INT NOT NULL,
    to_account INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    condition_type VARCHAR(30) NOT NULL,
    condition_value VARCHAR(50) NOT NULL,
    status VARCHAR(20) DEFAULT 'PENDING',
    deadline DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_account) REFERENCES accounts(id),
    FOREIGN KEY (to_account) REFERENCES accounts(id)
) ENGINE=InnoDB;

CREATE TABLE logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    rule_id INT,
    action VARCHAR(30),
    message VARCHAR(255),
    time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO accounts (name, balance) VALUES
('Alice', 10000.00),
('Bob',   5000.00),
('Carol', 2000.00);
