# Página de GTA V · cómo correrla

## Arquitectura (3 capas)

```
Navegador                      Servidor (Apache + PHP)                 Base de datos (MySQL)
───────────────────            ───────────────────────                 ─────────────────────
HTML + CSS + Bootstrap   ──►   páginas .php  (login, panel...)   ──►   gta_v
JS con fetch (AJAX)      ──►   api/*.php  (contestan JSON)       ──►     usuarios
SweetAlert2, Summernote        config/  (conexión PDO, sesiones)         publicaciones
                               subidas/ (imágenes y PDFs)                mensajes
```

- **Presentación:** las páginas `.html` de siempre + las nuevas `.php` (login, registro, panel, publicaciones, usuarios, bandeja, comunidad).
- **Lógica:** la API en `api/` (PHP con PDO y consultas preparadas). Responde JSON con códigos 200/201/400/401/403/404/405/409/500.
- **Datos:** MySQL de XAMPP. Las imágenes y los PDFs se guardan en `subidas/` y en la base solo va la ruta.

## Correrla en XAMPP

1. Abre el **XAMPP Control Panel** y dale Start a **Apache** y **MySQL**.
2. En http://localhost/phpmyadmin → pestaña **Importar** → escoge `bd/gta_v.sql` → Continuar.
3. Abre http://localhost/gta/ (la carpeta `C:\xampp\htdocs\gta` es un atajo a esta carpeta).

Cuentas de prueba (están en `bd/gta_v.sql`):

| Rol | Correo | Contraseña |
|---|---|---|
| admin | admin@gta.test | AdminGta2026 |
| usuario | usuario@gta.test | FrankGta2026 |

## Roles (RBAC)

| Puede... | visitante | usuario | admin |
|---|:-:|:-:|:-:|
| Ver Comunidad y mandar mensajes de contacto | ✔ | ✔ | ✔ |
| Crear publicaciones (imagen + PDF + texto con formato) | | ✔ | ✔ |
| Editar / borrar **sus** publicaciones | | ✔ | ✔ |
| Editar / borrar las de **cualquiera** | | | ✔ |
| Ver usuarios, editar su nombre/correo/rol, borrar cuentas | | | ✔ |
| Leer y borrar mensajes de contacto (con correo) | | | ✔ |

## Subirla a un hosting (InfinityFree)

1. Crea la cuenta y un sitio en InfinityFree. En **MySQL Databases** crea una base.
2. Entra a su phpMyAdmin e importa `bd/tabla_hosting.sql` (ese no trae `CREATE DATABASE`).
3. Crea `config/datos_hosting.php` con los 4 datos del panel ($servidor, $base, $usuario, $clave). Ese archivo no se sube a GitHub.
4. Con el **File Manager** (o FileZilla) sube todo a `htdocs/`.
5. Entra con las cuentas de prueba y **cámbiales la contraseña** (o crea otro admin y borra las de prueba).

