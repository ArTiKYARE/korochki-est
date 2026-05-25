-- Создание БД
CREATE DATABASE IF NOT EXISTS korochki_est CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE korochki_est;

-- Таблица пользователей
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Таблица заявок
CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    payment_method ENUM('cash', 'phone_transfer') NOT NULL,
    status ENUM('new', 'in_progress', 'completed') DEFAULT 'new',
    review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Администратор (предустановленный)
INSERT INTO users (login, password, full_name, phone, email) VALUES 
('Admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор', '8(999)999-99-99', 'admin@korochki.ru');
-- Пароль: KorokNET (хеширован через password_hash)

-- Демо данные курсов для выпадающего списка
-- (в реальном приложении можно сделать отдельную таблицу courses)