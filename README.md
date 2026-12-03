<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Ejecutar ASEIS con PostgreSQL

Ingeniería Económica y Sistemas Contables usan una sola base PostgreSQL, `appdb` por defecto. Copia `.env.example` a `.env` si aún no tienes ese archivo y define `DB_PASSWORD`. Construye la imagen desde la raíz del proyecto.

```powershell
docker compose build app
```

Si la instalación es nueva, ejecuta `docker compose run --rm --no-deps app php artisan key:generate --show` y copia el resultado a `APP_KEY` en `.env`.

Para iniciar una base nueva con el catálogo inicial de roles y permisos, ejecuta estos comandos desde la raíz.

```powershell
docker compose up -d --wait postgres
docker compose run --rm --no-deps app php artisan migrate --seed
docker compose up -d --wait
```

La aplicación queda en [localhost:8080](http://localhost:8080) y Adminer en [localhost:8082](http://localhost:8082). En Adminer, selecciona PostgreSQL y usa el servidor `postgres` con las credenciales de `.env`.

Si la instalación anterior usa MySQL, conserva su volumen `db_data` y los adjuntos de `storage/app`. El servicio PostgreSQL escribe en un volumen separado, `postgres_data`. Transfiere los registros a PostgreSQL antes de dirigir la aplicación a esa base. El archivo `appdb.sql` es un respaldo de MySQL.

Para ejecutar la suite contra un PostgreSQL temporal que se elimina al detener el servicio de pruebas, usa:

```powershell
docker compose -f tests/compose.yaml up --abort-on-container-exit --exit-code-from pruebas
```

## Administración de ASEIS

Desde la carpeta del proyecto, aplica la actualización del catálogo a la instalación RBAC existente.

```powershell
docker compose exec -T app php artisan migrate --path=database/migrations/2026_11_29_000000_agregar_permiso_crear_usuarios.php
```

La migración incorpora `usuarios.crear` y lo concede al rol `administrador` al introducir el permiso. En una instalación nueva, el seeder inicial incluye el permiso al crear el rol. Las concesiones posteriores se administran desde [Usuarios y roles](http://localhost:8080/admin/panel).

Una cuenta **activa** es **administradora operativa** cuando la unión de sus roles concede los siete permisos siguientes.

| Capacidad | Permisos efectivos |
|---|---|
| Consultar la administración | `usuarios.ver`, `roles.ver`, `permisos.ver` |
| Gestionar los roles de usuarios | `usuarios.asignar_roles`, `usuarios.retirar_roles` |
| Gestionar los permisos de roles | `roles.asignar_permisos`, `roles.retirar_permisos` |

La creación de cuentas requiere adicionalmente `usuarios.crear`. Cada cuenta nueva empieza sin roles. El panel muestra las secciones correspondientes a las capacidades concedidas. La ficha de una persona identifica todos los roles que conceden cada permiso.

En una instalación que ya tiene el historial administrativo, ejecuta estos comandos desde la raíz del proyecto para incorporar la gestión de estado.

```powershell
docker compose build app
docker compose up -d --wait postgres
docker compose run --rm --no-deps app php artisan migrate --path=database/migrations/2026_12_02_000000_agregar_estado_de_cuentas.php --force
docker compose up -d --no-deps app
```

Las cuentas existentes y las nuevas quedan activas por defecto. El permiso `usuarios.gestionar_estado` habilita **Desactivar cuenta** y **Reactivar cuenta** en la ficha y se concede inicialmente al rol `administrador`. Cada cambio exige un motivo y se puede consultar en **Ver historial**. Al desactivar una cuenta se revocan sus sesiones. Cuando se reincorpora, la persona debe volver a iniciar sesión con sus credenciales.

En la ficha de un rol, **Revisar impacto** muestra quiénes perderían o conservarían cada permiso en forma de recuentos. **Confirmar cambios** vuelve a calcular el impacto y pide otra confirmación cuando cambia. El panel y la API serializan las escrituras en una transacción de PostgreSQL. Una retirada que elimina la última cuenta administradora operativa se revierte.

## Recuperar la contraseña

Desde **Iniciar sesión → Olvidé mi contraseña**, introduce el correo de una cuenta activa. Abre el mensaje de ASEIS, pulsa **Definir una contraseña nueva** y confirma la nueva clave. ASEIS te devuelve al inicio de sesión. Cada enlace dura 60 minutos, admite un uso y caduca también si se emite otro o se desactiva la cuenta.

La imagen Docker contiene el código. Para incorporar los cambios, ejecuta los comandos de compilación y migración de estado de cuentas de la sección anterior. La recuperación utiliza la tabla existente `password_reset_tokens`.

**Gmail en Windows.** Con Docker en marcha, ejecuta este comando desde la carpeta del proyecto.

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\configurar-gmail.ps1
```

Introduce el correo remitente y, en el segundo campo de entrada oculta, la [contraseña de aplicación de Google](https://myaccount.google.com/apppasswords). El asistente comprueba la autenticación con Gmail por TLS y activa el correo al recrear el servicio `app`. La configuración se guarda en `%LOCALAPPDATA%\ASEIS\gmail.env`, fuera del proyecto y de OneDrive. Puedes ejecutar el mismo comando para sustituir la clave.

Para configurar SMTP manualmente, estas son las variables del `.env` privado que monta el servicio `app`.

| Variable | Valor |
|---|---|
| `APP_URL` | URL pública accesible desde el navegador del destinatario, incluido el puerto cuando corresponda. |
| `MAIL_MAILER` | `smtp` para usar el servidor SMTP. |
| `MAIL_HOST`, `MAIL_PORT` | Nombre accesible desde el contenedor y puerto del proveedor. |
| `MAIL_SCHEME` | `smtp` para STARTTLS o `smtps` para TLS implícito, según el proveedor. |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Credenciales privadas del proveedor. |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Dirección remitente autorizada y nombre visible de ASEIS. |

Tras cambiar la configuración, ejecuta `docker compose up -d --no-deps --force-recreate app`. Con `MAIL_MAILER=log`, los correos de recuperación se mantienen solo en memoria durante la petición. Para verificar el mensaje simulado y el flujo en la base aislada, ejecuta `docker compose -f tests/compose.yaml run --rm pruebas php artisan test --filter=RecuperacionContrasenaTest`.

**Prueba desde el navegador con un buzón local.** Con Compose en marcha, puedes conectar Mailpit a la red del proyecto. Su interfaz web queda disponible solo en tu equipo. [Documentación de Mailpit para Docker](https://mailpit.axllent.org/docs/install/docker/)

```powershell
docker run --rm -d --name aseis-buzon --network servidoraseis_laravel_net -p 127.0.0.1:8025:8025 axllent/mailpit
```

En el `.env` de desarrollo usa `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_HOST=aseis-buzon`, `MAIL_PORT=1025`, `MAIL_USERNAME=null` y `MAIL_PASSWORD=null`. Recrea el servicio `app`, solicita la recuperación con una cuenta de prueba y abre el mensaje en [el buzón local](http://localhost:8025). Al terminar, detén el buzón con `docker stop aseis-buzon` y restablece la configuración de correo de desarrollo.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
