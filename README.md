# ASEIS · Aplicación de apoyo a la decisión de inversión

Proyecto integrador de **Sistemas Contables**, **Ingeniería Económica** y **Técnicas de Programación para Internet**. Universidad de El Salvador, Facultad Multidisciplinaria Oriental, ciclo II-2026.

Aplicación web en **Laravel 12** con **PostgreSQL 17**, ejecutada con Docker. Integra el registro contable de ASEIS con la evaluación económica de sus alternativas de inversión: VPN, TIR, CAUE, B/C, depreciación, impuestos y reemplazo.

## Instalación rápida con los datos cargados

**Requisitos:** Git y Docker Desktop instalados y encendidos.

### 1. Clonar el repositorio

```powershell
git clone https://github.com/arianaSedi/proyecto-aseis.git
cd proyecto-aseis
```

### 2. Colocar el archivo `.env`

Copia el archivo `.env` entregado junto con el proyecto en la raíz de la carpeta `proyecto-aseis`, al lado de `docker-compose.yml`. Si lo recibiste como `env.txt`, renómbralo a `.env`.

Si no tienes ese archivo, crea uno desde la plantilla con `copy .env.example .env` (en Linux o Mac, `cp .env.example .env`) y completa al menos:

| Variable | Valor |
|---|---|
| `DB_PASSWORD` | Cualquier contraseña para la base de datos local |
| `APP_KEY` | El resultado de `docker compose run --rm --no-deps app php artisan key:generate --show` |
| `ASEIS_ADMIN_PASSWORD` | La contraseña de la cuenta de administrador |

### 3. Construir la imagen y encender la base de datos

```powershell
docker compose build app
docker compose up -d --wait postgres
```

La primera construcción tarda varios minutos, porque instala PHP, las dependencias y compila los estilos.

### 4. Crear las tablas y cargar los datos

```powershell
docker compose run --rm --no-deps app php artisan migrate --seed
```

Al terminar, la terminal muestra `Administrador listo: javier.paiz@aseis.test`.

### 5. Encender la aplicación

```powershell
docker compose up -d --wait
```

### 6. Abrir el sistema

Entra a **http://localhost:8080** e inicia sesión con la cuenta de administrador:

| Correo | Contraseña |
|---|---|
| `javier.paiz@aseis.test` | El valor de `ASEIS_ADMIN_PASSWORD` en `.env` |

Si `ASEIS_ADMIN_PASSWORD` está vacío, el paso 4 genera una contraseña segura y la muestra en la terminal. La contraseña puede cambiarse después desde **Perfil**.

La base de datos también se puede consultar con Adminer en **http://localhost:8082**: sistema PostgreSQL, servidor `postgres` y las credenciales de `.env`.

## Datos que carga el seeder

`php artisan migrate --seed` ejecuta `DatabaseSeeder`, que llama a estos seeders:

| Seeder | Datos |
|---|---|
| `RbacSeeder` | Roles (administrador, encargado de registro, evaluador económico) y permisos |
| `BloqueASeeder` | Alternativa A (prensa térmica DTF) y alternativa B (sublimación multiproducto), con las cotizaciones A1, A2, B1 y B2 |
| `AdminDocenteSeeder` | Cuenta administradora del docente, con acceso a todos los módulos. Correo y contraseña se leen de `ASEIS_ADMIN_EMAIL` y `ASEIS_ADMIN_PASSWORD` |
| `DemoContableSeeder` | 8 asientos contables y 2 eventos **de demostración**, marcados `[Demo]` |

La información contable real de ASEIS es confidencial y no se publica en este repositorio. Si se coloca el archivo privado `storage/app/private/bloque-b.json` antes del paso 4, el seeder carga esos movimientos de caja en lugar de los de demostración.

Para volver a empezar con la base limpia:

```powershell
docker compose run --rm --no-deps app php artisan migrate:fresh --seed
```

## Recorrido sugerido

| Módulo | Qué revisar |
|---|---|
| **Ingeniería económica → Alternativas** | Alternativas A y B con sus supuestos, cotizaciones, fuentes y evidencias |
| **Matemática financiera** | Factores P/F, F/P, P/A, A/P, F/A, A/F y conversión de tasas |
| **Evaluación económica** | Con TMAR 10: VPN, TIR, CAUE y B/C de cada cotización. A2 es la recomendada (VPN $766.76). Incluye análisis incremental y sensibilidad |
| **Depreciación** | Línea recta y suma de dígitos por cotización |
| **Después de impuestos** | Flujo con impuesto (por ejemplo 25 %) y comparación entre métodos de depreciación |
| **Reemplazo** | Vida económica: CAUE por año y año óptimo |
| **Sistemas contables → Registro contable** | Libro diario, catálogo, mayor y cuentas T (Caja con saldo de $1,850.00), hoja de trabajo y estados financieros |
| **Costos por evento** | Resultados de "[Demo] Venta de camisas" y "[Demo] Rifa de fin de ciclo" |
| **Usuarios y roles** | Cuentas, roles, permisos, impacto de cambios e historial |

## Pruebas automatizadas

Ejecuta la suite contra un PostgreSQL temporal que se elimina al terminar:

```powershell
docker compose -f tests/compose.yaml up --abort-on-container-exit --exit-code-from pruebas
```

## Crear otras cuentas

```powershell
docker compose exec app php artisan aseis:crear-usuario
docker compose exec app php artisan aseis:otorgar-admin correo@ejemplo.com
```

El primer comando crea una cuenta sin roles. El segundo le asigna el rol de administrador. Los roles también se gestionan desde **Usuarios y roles**.

## Administración de ASEIS

Una cuenta **activa** es **administradora operativa** cuando la unión de sus roles concede los siete permisos siguientes.

| Capacidad | Permisos efectivos |
|---|---|
| Consultar la administración | `usuarios.ver`, `roles.ver`, `permisos.ver` |
| Gestionar los roles de usuarios | `usuarios.asignar_roles`, `usuarios.retirar_roles` |
| Gestionar los permisos de roles | `roles.asignar_permisos`, `roles.retirar_permisos` |

La creación de cuentas requiere además `usuarios.crear`. Cada cuenta nueva empieza sin roles. El panel muestra las secciones correspondientes a las capacidades concedidas. La ficha de una persona identifica todos los roles que conceden cada permiso.

El permiso `usuarios.gestionar_estado` habilita **Desactivar cuenta** y **Reactivar cuenta** en la ficha, y se concede inicialmente al rol `administrador`. Cada cambio exige un motivo y se puede consultar en **Ver historial**. Al desactivar una cuenta se revocan sus sesiones.

En la ficha de un rol, **Revisar impacto** muestra quiénes perderían o conservarían cada permiso. **Confirmar cambios** vuelve a calcular el impacto y pide otra confirmación cuando cambia. Una retirada que elimina la última cuenta administradora operativa se revierte.

### Actualizar una instalación existente

En una instalación anterior, aplica las migraciones pendientes:

```powershell
docker compose build app
docker compose up -d --wait postgres
docker compose run --rm --no-deps app php artisan migrate --force
docker compose up -d --no-deps app
```

Si la instalación anterior usa MySQL, conserva su volumen `db_data` y los adjuntos de `storage/app`. El servicio PostgreSQL escribe en un volumen separado, `postgres_data`. Transfiere los registros a PostgreSQL antes de dirigir la aplicación a esa base.

## Recuperar la contraseña

Desde **Iniciar sesión → Olvidé mi contraseña**, introduce el correo de una cuenta activa. Abre el mensaje de ASEIS, pulsa **Definir una contraseña nueva** y confirma la nueva clave. Cada enlace dura 60 minutos, admite un solo uso y caduca si se emite otro o se desactiva la cuenta.

El envío de correos requiere configurar SMTP en `.env`. Con `MAIL_MAILER=log` los correos no se envían.

| Variable | Valor |
|---|---|
| `APP_URL` | URL accesible desde el navegador, incluido el puerto |
| `MAIL_MAILER` | `smtp` para usar el servidor SMTP |
| `MAIL_HOST`, `MAIL_PORT` | Servidor y puerto del proveedor |
| `MAIL_SCHEME` | `smtp` para STARTTLS o `smtps` para TLS implícito |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Credenciales privadas del proveedor |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Dirección remitente y nombre visible de ASEIS |

Tras cambiar la configuración, ejecuta `docker compose up -d --no-deps --force-recreate app`.

**Gmail en Windows.** Con Docker en marcha, ejecuta este asistente desde la carpeta del proyecto:

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\configurar-gmail.ps1
```

Introduce el correo remitente y la [contraseña de aplicación de Google](https://myaccount.google.com/apppasswords). La configuración se guarda en `%LOCALAPPDATA%\ASEIS\gmail.env`, fuera del proyecto.

## Seguridad

- El archivo `.env` no se incluye en el repositorio (`.gitignore`). Se entrega por aparte.
- Las contraseñas se guardan cifradas y los formularios usan protección CSRF.
- Las evidencias se almacenan en un disco privado y solo se sirven a cuentas con permiso.
- Cada ruta exige el permiso correspondiente del rol del usuario.

## Equipo

| Integrante | Asignatura |
|---|---|
| Fernando Josué Vides Meléndez | SC · TPI · IE |
| Miriam Isabel Castillo Portillo | IE |
| Ariana Jorleny Sedillo Flores | TPI |
| Bairon Leví Gómez Velásquez | SC · TPI · IE |
| Manuel Alejandro Solano Guzmán | SC · TPI · IE |