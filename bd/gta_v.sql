-- la base de datos de la pagina de gta v
-- se importa en phpmyadmin (pestaña Importar) o se pega en la pestaña SQL y se le da Continuar
-- tiene 3 tablas: usuarios (los que inician sesion), publicaciones (el crud con imagen y pdf) y mensajes (los del formulario de contacto)

-- crea la base si no existe, el utf8mb4 es pa que acepte acentos, ñ y hasta emojis
CREATE DATABASE IF NOT EXISTS gta_v CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gta_v;

-- ---------- usuarios ----------
-- la contraseña NO se guarda tal cual, se guarda el hash que saca password_hash() de php (por eso es de 255)
-- el rol dice que puede hacer cada quien: admin (todo) o usuario (nomas lo suyo)
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT,
  nombre VARCHAR(40) NOT NULL,
  correo VARCHAR(120) NOT NULL,
  clave VARCHAR(255) NOT NULL,
  rol VARCHAR(10) NOT NULL DEFAULT 'usuario',
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_usuarios PRIMARY KEY (id),
  -- no puede haber dos cuentas con el mismo correo
  CONSTRAINT uq_usuarios_correo UNIQUE (correo),
  -- el rol nomas puede ser uno de estos dos
  CONSTRAINT ck_usuarios_rol CHECK (rol IN ('admin', 'usuario'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- publicaciones ----------
-- lo que suben los usuarios desde el panel: titulo, texto con formato (html del editor), una imagen y un pdf
-- la imagen y el pdf NO se guardan en la base, se guardan en la carpeta subidas/ y aqui nomas va la ruta
CREATE TABLE IF NOT EXISTS publicaciones (
  id INT AUTO_INCREMENT,
  usuario_id INT NOT NULL,
  titulo VARCHAR(100) NOT NULL,
  personaje VARCHAR(20) NOT NULL,
  contenido TEXT NOT NULL,
  imagen VARCHAR(255) NOT NULL,
  pdf VARCHAR(255) NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- el ON UPDATE hace que mysql ponga la fecha solito cada que se edita
  actualizado DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT pk_publicaciones PRIMARY KEY (id),
  -- la llave foranea: cada publicacion es de un usuario que si existe
  -- el ON DELETE CASCADE borra sus publicaciones si se borra el usuario
  CONSTRAINT fk_publicaciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT ck_publicaciones_personaje CHECK (personaje IN ('Michael', 'Franklin', 'Trevor', 'Lester', 'Lamar', 'Chop'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- mensajes ----------
-- los del formulario de contacto (esta ya estaba)
CREATE TABLE IF NOT EXISTS mensajes (
  id INT AUTO_INCREMENT,
  nombre VARCHAR(40) NOT NULL,
  correo VARCHAR(120) NOT NULL,
  personaje VARCHAR(20) NOT NULL,
  seccion VARCHAR(20) NOT NULL,
  terminado VARCHAR(2) NOT NULL,
  mensaje VARCHAR(300) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_mensajes PRIMARY KEY (id),
  CONSTRAINT ck_mensajes_terminado CHECK (terminado IN ('Sí', 'No'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- intentos de login fallidos ----------
-- cada vez que alguien pone mal la contraseña se guarda aqui (correo, ip y hora)
-- si hay muchos en poquito tiempo el login lo bloquea un rato (pa que no adivinen contraseñas)
-- va en la base y no en la sesion porque la sesion se la pueden saltar borrando la cookie
CREATE TABLE IF NOT EXISTS intentos_login (
  id INT AUTO_INCREMENT,
  correo VARCHAR(120) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pk_intentos_login PRIMARY KEY (id),
  -- los indices hacen que buscar por correo o por ip sea rapido
  INDEX idx_intentos_correo (correo, fecha),
  INDEX idx_intentos_ip (ip, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- cuentas de prueba ----------
-- admin@gta.test con clave AdminGta2026 (rol admin)
-- usuario@gta.test con clave FrankGta2026 (rol usuario)
-- son nomas pa probar, en el hosting cambiales la clave o crea otras
-- el INSERT IGNORE no hace nada si ya existen (por el UNIQUE del correo)
INSERT IGNORE INTO usuarios (nombre, correo, clave, rol) VALUES
  ('Admin', 'admin@gta.test', '$2y$12$39AgSGE0wtAiI/oivuDDPuWumWTsFjsLaipsofqHbuDpJvqc6O/Iy', 'admin'),
  ('Franklin', 'usuario@gta.test', '$2y$12$t/w/Fa1Np2YoBAiT6t9fUOSvAG7gO2ZogxYF7/iGoSHuE7JLXebhq', 'usuario');
