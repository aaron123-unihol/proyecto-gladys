CREATE DATABASE puerquitos_chuy;

CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol VARCHAR(20) DEFAULT 'empleado'
);

CREATE TABLE productos (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50),
    stock DECIMAL(10,2) NOT NULL,
    precio DECIMAL(10,2) NOT NULL
);

-- Usuario de prueba (password: admin123)
INSERT INTO usuarios (usuario, password, rol) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Datos de ejemplo para productos
INSERT INTO productos (nombre, categoria, stock, precio) VALUES 
('Pierna de Cerdo', 'Cerdo', 50.0, 95.0),
('Chicharrón', 'Procesados', 5.0, 120.0),
('Costilla', 'Cerdo', 20.0, 110.0);

INSERT INTO usuario (nombre, correo, cargo, rol, activo) 
VALUES ('Administrador', 'admin@chuy.com', 'Gerente', 'ADMIN', true);