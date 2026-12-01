# Página de GTA V · cómo correrla

## Arquitectura (3 capas)

```
Navegador / Postman            Servidor (Apache + PHP)                 Base de datos (MySQL)
───────────────────            ───────────────────────                 ─────────────────────
HTML + CSS + Bootstrap   ──►   páginas .php  (login, panel...)   ──►   gta_v
JS con fetch (AJAX)      ──►   api/*.php  (contestan JSON)       ──►     usuarios
SweetAlert2, Summernote        config/  (conexión PDO, sesiones)         publicaciones
Postman / Newman (Node)        subidas/ (imágenes y PDFs)                mensajes
```

- **Presentación:** las páginas `.html` de siempre + las nuevas `.php` (login, registro, panel, publicaciones, usuarios, bandeja, comunidad).
- **Lógica:** la API en `api/` (PHP con PDO y consultas preparadas). Responde JSON con códigos 200/201/400/401/403/404/405/409/413/429/500.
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

## Probar la API con Postman y Node.js

**En Postman:**
1. Import → `postman/gta-v-api.postman_collection.json` y `postman/local.postman_environment.json`.
2. Arriba a la derecha escoge el entorno **GTA V local**.
3. Settings → General → **Working Directory**: pon la carpeta `postman` de este proyecto (ahí están los archivos que se suben en las pruebas).
4. Clic derecho en la colección → **Run collection**.

**Con Node.js (Newman, corre las mismas pruebas desde la terminal):**

```powershell
npm install
npm test
```

`npm run test:reporte` además hace un reporte bonito en `postman/reporte.html`.

## Subirla a un hosting (InfinityFree)

1. Crea la cuenta y un sitio en InfinityFree. En **MySQL Databases** crea una base.
2. Entra a su phpMyAdmin e importa `bd/tabla_hosting.sql` (ese no trae `CREATE DATABASE`).
3. Copia `config/datos_hosting.ejemplo.php` como `config/datos_hosting.php` y pon los 4 datos del panel.
4. Con el **File Manager** (o FileZilla) sube todo a `htdocs/` **menos** `node_modules/`, `package.json` y `postman/`.
5. Entra con las cuentas de prueba y **cámbiales la contraseña** (o crea otro admin y borra las de prueba).

Ojo: InfinityFree tiene una protección anti-bots que bloquea a Postman, por eso las pruebas automáticas se corren en local y en el hosting se prueba desde el navegador.
