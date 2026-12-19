SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS Task_Tag;
DROP TABLE IF EXISTS Task;
DROP TABLE IF EXISTS Tag;
DROP TABLE IF EXISTS Status;
DROP TABLE IF EXISTS Type;
DROP TABLE IF EXISTS Context;
DROP TABLE IF EXISTS Energy;
DROP TABLE IF EXISTS Priority;

-- Lookup Tables
CREATE TABLE Priority (
    idPriority INT AUTO_INCREMENT PRIMARY KEY,
    priorityLevel VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Energy (
    idEnergy INT AUTO_INCREMENT PRIMARY KEY,
    energyLevel VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Context (
    idContext INT AUTO_INCREMENT PRIMARY KEY,
    context VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Type (
    idType INT AUTO_INCREMENT PRIMARY KEY,
    taskType VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Status (
    idStatus INT AUTO_INCREMENT PRIMARY KEY,
    status VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Tag (
    idTag INT AUTO_INCREMENT PRIMARY KEY,
    tagName VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Main Task Table
CREATE TABLE Task (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    createdDate DATE NOT NULL,
    dueDate DATE NULL,
    updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completionPct TINYINT UNSIGNED NOT NULL DEFAULT 0,
    idPriority INT NOT NULL,
    idEnergy INT NOT NULL,
    idContext INT NOT NULL,
    idType INT NOT NULL,
    idStatus INT NOT NULL DEFAULT 1,
    CONSTRAINT fk_task_priority FOREIGN KEY (idPriority) REFERENCES Priority(idPriority) ON UPDATE CASCADE,
    CONSTRAINT fk_task_energy FOREIGN KEY (idEnergy) REFERENCES Energy(idEnergy) ON UPDATE CASCADE,
    CONSTRAINT fk_task_context FOREIGN KEY (idContext) REFERENCES Context(idContext) ON UPDATE CASCADE,
    CONSTRAINT fk_task_type FOREIGN KEY (idType) REFERENCES Type(idType) ON UPDATE CASCADE,
    CONSTRAINT fk_task_status FOREIGN KEY (idStatus) REFERENCES Status(idStatus) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Associative Table for Many-to-Many Tags
CREATE TABLE Task_Tag (
    id INT NOT NULL,
    idTag INT NOT NULL,
    PRIMARY KEY (id, idTag),
    CONSTRAINT fk_tasktag_task FOREIGN KEY (id) REFERENCES Task(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tasktag_tag FOREIGN KEY (idTag) REFERENCES Tag(idTag) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed Lookup Data (preserving your front-end & DB values)
INSERT INTO Priority (idPriority, priorityLevel) VALUES
(1, 'Critical'),
(2, 'High'),
(3, 'Medium'),
(4, 'Low'),
(5, 'Minimal');

INSERT INTO Energy (idEnergy, energyLevel) VALUES
(1, 'High Intensity'),
(2, 'Moderate'),
(3, 'Low Energy');

INSERT INTO Context (idContext, context) VALUES
(1, 'Work'),
(2, 'Home'),
(3, 'Errand'),
(4, 'Personal Development');

INSERT INTO Type (idType, taskType) VALUES
(1, 'One-time'),
(2, 'Recurring'),
(3, 'Long-term Project');

INSERT INTO Status (idStatus, status) VALUES
(1, 'Pending'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'Archived');

INSERT INTO Tag (idTag, tagName) VALUES
(1, 'Urgent'),
(2, 'Project-X'),
(3, 'UFAZ'),
(4, 'Data-Science'),
(5, 'Backend');

-- Seed Tasks
INSERT INTO Task (id, title, description, createdDate, dueDate, completionPct, idPriority, idEnergy, idContext, idType, idStatus) VALUES
(1, 'Submit Report', 'Final phase submission', '2026-04-20', '2026-04-22', 100, 1, 1, 1, 1, 3),
(2, 'Buy Groceries', 'Milk and bread', '2026-05-01', '2026-05-10', 0, 4, 3, 3, 2, 1),
(3, 'Model Training', 'Train a Random Forest classifier using preprocessed credit scoring data', '2026-04-15', '2026-04-01', 60, 1, 2, 4, 3, 2),
(4, 'Performance Evaluation', 'Calculate F1-score and confusion matrix for the sentiment analysis model', '2026-05-10', '2026-04-22', 0, 3, 3, 1, 1, 1),
(5, 'Hyperparameter Tuning', 'Optimize XGBoost parameters using Bayesian optimization to improve accuracy', '2026-04-18', '2026-04-05', 40, 2, 2, 4, 3, 2);

INSERT INTO Task_Tag (id, idTag) VALUES
(1, 1),
(1, 2),
(3, 3),
(3, 4),
(5, 4),
(5, 5);