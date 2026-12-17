SET NAMES utf8mb4;
CREATE TABLE tiendas (id INT PRIMARY KEY, nombre VARCHAR(60) UNIQUE NOT NULL) ENGINE=InnoDB;
CREATE TABLE cuentas (id INT PRIMARY KEY, usuario VARCHAR(30) UNIQUE NOT NULL, clave VARCHAR(255) NOT NULL, nombre VARCHAR(60) NOT NULL) ENGINE=InnoDB;
CREATE TABLE permisos (
 cuenta INT, tienda INT, rol ENUM('Cajero','Jefe de tienda','Auditoría') NOT NULL,
 PRIMARY KEY(cuenta,tienda), FOREIGN KEY(cuenta) REFERENCES cuentas(id), FOREIGN KEY(tienda) REFERENCES tiendas(id)
) ENGINE=InnoDB;
CREATE TABLE turnos (
 codigo VARCHAR(12) PRIMARY KEY, tienda INT NOT NULL, cajero INT NOT NULL, fecha DATE NOT NULL,
 fondo INT UNSIGNED NOT NULL, estado ENUM('Abierto','En revisión','Cerrado') NOT NULL, version INT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY(cajero,tienda) REFERENCES permisos(cuenta,tienda)
) ENGINE=InnoDB;
CREATE TABLE movimientos (
 serie VARCHAR(12), numero VARCHAR(20), turno VARCHAR(12) NOT NULL,
 tipo ENUM('Venta','Retiro','Devolución') NOT NULL, medio ENUM('Efectivo','Tarjeta','Digital') NOT NULL,
 importe INT UNSIGNED NOT NULL CHECK(importe>0), PRIMARY KEY(serie,numero),
 FOREIGN KEY(turno) REFERENCES turnos(codigo), CHECK(tipo<>'Retiro' OR medio='Efectivo')
) ENGINE=InnoDB;
CREATE TABLE arqueos (
 turno VARCHAR(12), version INT UNSIGNED, contado BIGINT NOT NULL, creado DATETIME NOT NULL,
 PRIMARY KEY(turno,version), FOREIGN KEY(turno) REFERENCES turnos(codigo)
) ENGINE=InnoDB;
CREATE TABLE lineas (
 turno VARCHAR(12), version INT UNSIGNED, valor INT UNSIGNED, cantidad INT UNSIGNED NOT NULL,
 PRIMARY KEY(turno,version,valor), FOREIGN KEY(turno,version) REFERENCES arqueos(turno,version)
) ENGINE=InnoDB;
CREATE TABLE cierres (
 turno VARCHAR(12) PRIMARY KEY, version INT UNSIGNED NOT NULL, esperado BIGINT NOT NULL, diferencia BIGINT NOT NULL,
 resultado ENUM('Cuadrado','Cerrado con diferencia') NOT NULL, motivo VARCHAR(500) NOT NULL, actor INT NOT NULL, instante DATETIME NOT NULL,
 FOREIGN KEY(turno,version) REFERENCES arqueos(turno,version), FOREIGN KEY(actor) REFERENCES cuentas(id),
 CHECK(diferencia=0 OR CHAR_LENGTH(TRIM(motivo))>0)
) ENGINE=InnoDB;
CREATE TABLE historial (
 id INT AUTO_INCREMENT PRIMARY KEY, turno VARCHAR(12) NOT NULL, version INT UNSIGNED NOT NULL,
 accion ENUM('Envío','Devolución','Cierre') NOT NULL, motivo VARCHAR(500) NOT NULL, actor INT NOT NULL, instante DATETIME NOT NULL,
 UNIQUE(turno,version,accion), FOREIGN KEY(turno,version) REFERENCES arqueos(turno,version), FOREIGN KEY(actor) REFERENCES cuentas(id)
) ENGINE=InnoDB;
