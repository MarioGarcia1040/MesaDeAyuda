# Sistema de Mesa de Ayuda

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4-DD4814?style=for-the-badge&logo=codeigniter&logoColor=white)
![Shield](https://img.shields.io/badge/Shield-Authentication-red?style=for-the-badge)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

Sistema de mesa de ayuda (Help Desk) desarrollado con **PHP (CodeIgniter 4)**, **JavaScript**, **CSS** y **MySQL/MariaDB**. Utiliza **CodeIgniter Shield** para autenticación y control de acceso, y **AdminLTE** como plantilla de la interfaz administrativa.

## Características principales

- Registro y seguimiento de tickets.
- Estados de ticket: abierto, en proceso, resuelto y cerrado.
- Clasificación de tickets por categoría y prioridad.
- Gestión de usuarios.
- Control de acceso por grupos y permisos con CodeIgniter Shield.
- Interfaz basada en AdminLTE.
- Arquitectura MVC.

## Requisitos del servidor

- PHP 8.3 u 8.4 (recomendado).
- MySQL 8.4+ o MariaDB 10.11+ (recomendado).
- Composer 2.x.
- Extensiones PHP: `intl`, `mbstring`, `json`, `mysqlnd`, `curl`, `openssl`, `fileinfo`.

### Compatibilidad de versiones PHP

| Versión PHP | Estado |
|-------------|--------|
| 8.5 | ⚠️ Sin probar |
| 8.4 | ✅ Recomendada |
| 8.3 | ✅ Recomendada |
| 8.2 | ❌ Fin de soporte (31/12/2026) |
| 8.1 o anterior | ❌ Fin de soporte |

> [!WARNING]
> Las versiones de PHP sin soporte ya no reciben correcciones de seguridad y no deben usarse en producción.

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/MarioGarcia1040/MesaDeAyuda.git
cd MesaDeAyuda
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar el entorno

```bash
cp env .env
php spark key:generate
```

### 4. Crear la base de datos

```sql
CREATE DATABASE mesa_de_ayuda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Editar el archivo `.env`

```env
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'

database.default.hostname = localhost
database.default.database = mesa_de_ayuda
database.default.username = usuario
database.default.password = contraseña
database.default.DBDriver = MySQLi

email.protocol   = 'smtp'
email.fromEmail  = 'soporte@example.com'
email.fromName   = 'Mesa de Ayuda'
email.SMTPHost   = 'smtp.example.com'
email.SMTPUser   = 'soporte@example.com'
email.SMTPPass   = 'contraseña'
email.SMTPPort   = 587
email.SMTPCrypto = 'tls'
```

### 6. Ejecutar las migraciones

```bash
php spark migrate --all
```

Incluye las tablas de la aplicación y las de Shield: `users`, `auth_identities`, `auth_logins`, `auth_token_logins`, `auth_remember_tokens`, `auth_groups_users` y `auth_permissions_users`.

### 7. Crear el usuario administrador

```bash
php spark shield:user create -n admin -e admin@example.com
php spark shield:user addgroup -n admin -g admin
```

### 8. Iniciar el servidor de desarrollo

```bash
php spark serve
```

Accede desde `http://localhost:8080`.

## Grupos y permisos

Los grupos y permisos se declaran en `app/Config/AuthGroups.php`. Un permiso debe existir en `$permissions` antes de asignarlo:

```php
public array $permissions = [
    // ...
    'tickets.crear'    => 'Puede crear tickets',
    'tickets.editar'   => 'Puede editar tickets',
    'tickets.eliminar' => 'Puede eliminar tickets',
];

public array $matrix = [
    // ...
    'admin' => [
        'tickets.*',
    ],
];
```

Es preferible asignar permisos a grupos y no a usuarios individuales.

## Despliegue en producción

### Configuración

```env
CI_ENVIRONMENT = production
app.baseURL = 'https://tu-dominio.example.com/'
```

El DocumentRoot del servidor web debe apuntar a la carpeta `public/`, nunca a la raíz del proyecto.

```text
/var/www/MesaDeAyuda/public
```

### Dependencias

```bash
composer install --no-dev -o
```

### Permisos (Linux)

El usuario del servidor web debe poder escribir en `writable/` y `public/uploads/`. El usuario `www-data` es un ejemplo; puede variar según el servidor.

```bash
sudo chown -R www-data:www-data writable public/uploads
sudo chmod -R 755 writable public/uploads
```

### Hosting solo con FTP (sin SSH)

1. En tu equipo, sobre una copia del proyecto, ejecuta `composer install --no-dev -o`.
2. Sube el proyecto por FTP, incluida la carpeta `vendor/`.
3. Crea el archivo `.env` de producción en el servidor, con su propia configuración.
4. Ejecuta las migraciones en una base de datos local limpia, expórtala a SQL e impórtala con la herramienta del hosting (por ejemplo, phpMyAdmin). No incluyas datos de prueba.

Para cambios posteriores de estructura, aplica solo el SQL de los cambios. No reimportes la base completa, porque podrías perder datos.

## Seguridad y mantenimiento

Revisa las dependencias vulnerables:

```bash
composer audit
```

Actualiza y prueba en desarrollo antes de llevar los cambios a producción:

```bash
composer update
```

Buenas prácticas:

- No subir el archivo `.env` al repositorio.
- Mantener PHP, CodeIgniter y Shield actualizados.
- Usar HTTPS en producción.
- Respaldar periódicamente la base de datos.
- Limitar la escritura a los directorios necesarios.
- Restringir el acceso administrativo por roles.
- Revisar los registros de autenticación y acceso.

## Contribuciones

Las contribuciones son bienvenidas. Antes de enviar un Pull Request:

1. Sigue los estándares de CodeIgniter 4.
2. Documenta las funcionalidades nuevas.
3. Prueba los cambios.
4. Agrega una migración si modificas la base de datos.

Consulta `CONTRIBUTING.md` para más detalles.

## Licencia

Este proyecto está bajo la licencia MIT. Consulta el archivo `LICENSE`.
