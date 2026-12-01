-- es la misma base que bd/gta_v.sql pero escrita pa SQL Server (se corre en SQL Server Management Studio)
-- ojo: la pagina con xampp usa MySQL, este nomas es la version de sql server de las mismas tablas

-- si la base no existe la crea, el COLLATE es pa que acepte acentos y ñ y no le importen mayusculas
IF DB_ID('gta_v') IS NULL
  CREATE DATABASE gta_v COLLATE Modern_Spanish_CI_AS;
GO

USE gta_v;
GO

-- ---------- usuarios ----------
IF OBJECT_ID('dbo.usuarios', 'U') IS NULL
BEGIN
  CREATE TABLE dbo.usuarios (
    id INT IDENTITY(1,1) NOT NULL,              -- IDENTITY es el auto_increment de sql server
    nombre NVARCHAR(40) NOT NULL,               -- NVARCHAR pa que se guarden bien los acentos y la ñ
    correo NVARCHAR(120) NOT NULL,
    clave NVARCHAR(255) NOT NULL,               -- el hash de la contraseña, no la contraseña
    rol NVARCHAR(10) NOT NULL
      CONSTRAINT DF_usuarios_rol DEFAULT 'usuario',
    fecha DATETIME2 NOT NULL
      CONSTRAINT DF_usuarios_fecha DEFAULT SYSDATETIME(),
    CONSTRAINT PK_usuarios PRIMARY KEY (id),
    CONSTRAINT UQ_usuarios_correo UNIQUE (correo),
    CONSTRAINT CK_usuarios_rol CHECK (rol IN ('admin', 'usuario'))
  );
END
GO

-- ---------- publicaciones ----------
IF OBJECT_ID('dbo.publicaciones', 'U') IS NULL
BEGIN
  CREATE TABLE dbo.publicaciones (
    id INT IDENTITY(1,1) NOT NULL,
    usuario_id INT NOT NULL,
    titulo NVARCHAR(100) NOT NULL,
    personaje NVARCHAR(20) NOT NULL,
    contenido NVARCHAR(MAX) NOT NULL,           -- el html del editor, NVARCHAR(MAX) es como el TEXT de mysql
    imagen NVARCHAR(255) NOT NULL,              -- la ruta de la imagen en subidas/imagenes
    pdf NVARCHAR(255) NULL,                     -- la ruta del pdf (puede no tener)
    fecha DATETIME2 NOT NULL
      CONSTRAINT DF_publicaciones_fecha DEFAULT SYSDATETIME(),
    actualizado DATETIME2 NULL,                 -- sql server no tiene ON UPDATE, esto lo tendria que poner el php
    CONSTRAINT PK_publicaciones PRIMARY KEY (id),
    CONSTRAINT FK_publicaciones_usuario FOREIGN KEY (usuario_id) REFERENCES dbo.usuarios (id) ON DELETE CASCADE,
    CONSTRAINT CK_publicaciones_personaje CHECK (personaje IN ('Michael', 'Franklin', 'Trevor', 'Lester', 'Lamar', 'Chop'))
  );
END
GO

-- ---------- mensajes ----------
IF OBJECT_ID('dbo.mensajes', 'U') IS NULL
BEGIN
  CREATE TABLE dbo.mensajes (
    id INT IDENTITY(1,1) NOT NULL,
    nombre NVARCHAR(40) NOT NULL,
    correo NVARCHAR(120) NOT NULL,
    personaje NVARCHAR(20) NOT NULL,
    seccion NVARCHAR(20) NOT NULL,
    terminado NVARCHAR(2) NOT NULL,
    mensaje NVARCHAR(300) NOT NULL,
    fecha DATETIME2 NOT NULL
      CONSTRAINT DF_mensajes_fecha DEFAULT SYSDATETIME(),
    CONSTRAINT PK_mensajes PRIMARY KEY (id),
    CONSTRAINT CK_mensajes_terminado CHECK (terminado IN (N'Sí', N'No'))
  );
END
GO

-- ---------- intentos de login fallidos ----------
IF OBJECT_ID('dbo.intentos_login', 'U') IS NULL
BEGIN
  CREATE TABLE dbo.intentos_login (
    id INT IDENTITY(1,1) NOT NULL,
    correo NVARCHAR(120) NOT NULL,
    ip NVARCHAR(45) NOT NULL,
    fecha DATETIME2 NOT NULL
      CONSTRAINT DF_intentos_login_fecha DEFAULT SYSDATETIME(),
    CONSTRAINT PK_intentos_login PRIMARY KEY (id),
    INDEX IX_intentos_correo (correo, fecha),
    INDEX IX_intentos_ip (ip, fecha)
  );
END
GO

-- ---------- cuentas de prueba (las mismas que en mysql) ----------
IF NOT EXISTS (SELECT 1 FROM dbo.usuarios WHERE correo = 'admin@gta.test')
  INSERT INTO dbo.usuarios (nombre, correo, clave, rol)
  VALUES ('Admin', 'admin@gta.test', '$2y$12$39AgSGE0wtAiI/oivuDDPuWumWTsFjsLaipsofqHbuDpJvqc6O/Iy', 'admin');
IF NOT EXISTS (SELECT 1 FROM dbo.usuarios WHERE correo = 'usuario@gta.test')
  INSERT INTO dbo.usuarios (nombre, correo, clave, rol)
  VALUES ('Franklin', 'usuario@gta.test', '$2y$12$t/w/Fa1Np2YoBAiT6t9fUOSvAG7gO2ZogxYF7/iGoSHuE7JLXebhq', 'usuario');
GO
