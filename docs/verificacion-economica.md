# ASEIS · Verificación económica local

## Estado de la instalación

La consulta de lectura a `appdb` encontró MySQL 8.0.46, una cuenta con el rol administrador, cero alternativas y cero cotizaciones. Las verificaciones de escritura utilizaron bases aisladas. Los precios del Bloque A siguen disponibles en las maquetas identificadas como históricas. La portada calcula cantidades y precios extremos con los registros operativos y exige los permisos de lectura de alternativas y cotizaciones.

## Activación en la instalación principal

Desde la raíz de `proyecto-aseis`, con el servicio `app` en marcha, este comando aplica las migraciones pendientes a la conexión configurada en Laravel. En esta instalación es `appdb`.

```powershell
docker compose exec app php artisan migrate
```

Las dos migraciones nuevas añaden las restricciones de rangos de MySQL, la tabla de historial y el permiso `historial.ver`. La migración comprueba los valores existentes antes de añadir las restricciones. Una infracción requiere revisar el registro. El historial comienza con los cambios posteriores a la migración. El rol administrador existente recibe acceso inicial a su consulta.

El siguiente comando incorpora también los cambios de configuración de Docker.

```powershell
docker compose up -d --pull never --no-build
```

Compose puede recrear los contenedores afectados y conserva el volumen configurado de MySQL. La configuración enlaza los puertos publicados a la interfaz local, pide credenciales en phpMyAdmin y admite evidencias de 10 MB con solicitudes de hasta 12 MB. El contenedor de pruebas confirmó ambos límites. La instalación principal seguía con su configuración anterior al entregar estos cambios.

## Problemas corregidos y archivos

Los nombres agrupados en cada fila se encuentran bajo el directorio indicado.

| Área | Archivos | Efecto visible |
|---|---|---|
| Portada | `routes/web.php`, `app/Http/Controllers/InicioController.php`, `resources/views/inicio.blade.php` | Los recuentos, proveedores y precios extremos salen de la base. Una cuenta autorizada ve la ausencia de registros. |
| Fuentes históricas | `routes/maquetas.php`, `database/seeders/BloqueASeeder.php`, `resources/views/layouts/sistema.blade.php` | Las maquetas identifican el Bloque A como referencia. El seeder explícito de referencia respeta los registros que ya tienen el mismo código. |
| Selección y cálculo | En `app/Http/Controllers/Economia/`, `DepreciacionController.php`, `EvaluacionEconomicaController.php`, `ImpuestosController.php`, `ReemplazoController.php` y `MatematicaFinancieraController.php`. También `app/Support/OfertasEconomicas.php`, `app/Support/NavegacionEconomica.php` y `app/Services/FlujosAnuales.php` | Un código inválido detiene el cálculo con HTTP 422. Cada oferta identifica alternativa, proveedor e inversión. La evaluación y los impuestos reutilizan VPN y TIR. |
| Resultados | En `resources/views/`, `evaluacion/index.blade.php`, `depreciacion/index.blade.php`, `economia/escenario.blade.php`, `economia/sin-oferta.blade.php` y `economia/matematica.blade.php` | Los resultados muestran origen de tasas, períodos y supuestos. Impuestos y reemplazo cuentan con selector HTML y conservan JSON. Si difieren las vidas útiles, la comparación pide un horizonte común. |
| Registro y evidencias | En `app/Http/Controllers/Economia/`, `AlternativaController.php` y `CotizacionController.php`. También `app/Support/ReglasEconomicas.php`, `app/Models/Cotizacion.php`, `config/filesystems.php` y `bootstrap/app.php` | Importes compatibles con DECIMAL(14,2), precio positivo, vida útil de 1 a 100 años, salvamento de 0 a 100 con cuatro decimales y mensajes en español. Se comprueban el tipo de archivo, la extensión, el tamaño y la relación. Los códigos siguen siendo únicos en su tabla. |
| Formularios y búsqueda | En `resources/views/`, `alternativas/form.blade.php`, `alternativas/index.blade.php`, `alternativas/show.blade.php`, `cotizaciones/form.blade.php` y `components/campo.blade.php` | Búsqueda por proveedor con parámetros SQL, salidas escapadas y enlace **Evaluar** para la oferta elegida. Los formularios señalan los límites y los supuestos iniciales. |
| Historial y acceso | `app/Services/Historial.php`, `app/Services/Asignaciones.php`, `app/Models/Permiso.php`, `app/Http/Controllers/PanelAdministracionController.php`, `routes/administracion.php` y las vistas `resources/views/admin/layout.blade.php` e `historial.blade.php` | Las correcciones de precios, ingresos y costos, y las altas y bajas de roles o permisos, registran actor, fecha UTC, registro, campo y valores anterior y nuevo. La escritura del historial participa en la transacción del cambio. |
| Esquema | En `database/migrations/`, `2026_11_30_000000_validar_importes_y_supuestos.php` y `2026_11_30_000001_create_historial_table.php` | MySQL también rechaza valores fuera de los rangos económicos. Se conservaron los índices únicos, las relaciones y la política existente de borrado. |
| Servicios locales | `Servidor Aseis/docker-compose.yml`, `Servidor Aseis/apache/evidencias.ini`, `tests/compose.yaml` | Se elimina el acceso automático de root en phpMyAdmin y se alinea la carga que acepta PHP con el formulario. El servicio de pruebas usa el mismo INI. |
| Verificación | `tests/TestCase.php`, `tests/Support/retirar_rol_concurrente.php`, `tests/Feature/ConcurrenciaAdministrativaTest.php`, `tests/Feature/InterfazPermisosTest.php` y `tests/Feature/EconomiaVerificableTest.php` | La suite comprueba la base efectiva antes de escribir. Incluye el formulario abierto durante una revocación, la reversión de una edición con archivo y el acceso autorizado al historial. |
| Documentación | `docs/etapa-4-interfaz.md` y este informe | La descripción histórica remite al comportamiento vigente. |

## Comprobaciones

PHPUnit 11.5.58 se ejecutó con el PHP 8.4.28 de la imagen local. La suite anterior al cambio pasó sus 45 pruebas. La suite final en MySQL pasó **53 pruebas y 1 198 aserciones**. Laravel confirmó `mysql` y `SELECT DATABASE()` devolvió `aseis_rbac_testing` en el servicio de pruebas, con almacenamiento temporal y sin volúmenes de la instalación. Las pruebas de adjuntos utilizaron discos simulados.

En SQLite, Laravel confirmó `sqlite` y `:memory:`. La consulta `PRAGMA database_list` mostró la base principal sin archivo. Pasaron 51 pruebas con 1 182 aserciones. Se omitieron las dos específicas de MySQL (CHECK y concurrencia entre conexiones), que sí pasaron en MySQL.

| Caso | Resultado comprobado |
|---|---|
| Inversión de $100, ingreso neto al año de $110, salvamento cero | VPN de $0.00 al 10 %, TIR del 10 %, B/C de 1 y VPN de $10.00 al 0 %. Sin ingresos posteriores, VPN de −$100.00 y TIR indeterminada. |
| Impuesto simulado del 20 %, TMAR cero y depreciación de $100 en un año | La utilidad gravable es $10, el impuesto $2, el flujo después de impuestos $108 y el VPN $8. |
| Reemplazo a un año, inversión de $100, mantenimiento y TMAR cero, pérdida de valor del 30 % | La reventa estimada es $70 y el CAUE es $30. |
| Proveedor O'Brien | Se registra, se recupera por búsqueda y se muestra escapado. Los ordenamientos de las consultas usan campos fijos. |
| Formulario abierto en una sesión y permiso retirado desde otra | El guardado recibe HTTP 403, conserva registro y evidencia, y el historial registra la revocación. |
| Fallo de edición después de cargar el archivo sustituto | Se revierte el cambio de monto y su historial, se conserva el archivo anterior y se descarta el sustituto. |
| Lectura del historial y de evidencias | Una cuenta autorizada puede consultarlos. Una cuenta sin el permiso correspondiente recibe HTTP 403. La consulta del historial presenta únicamente los campos previstos. |
| Códigos y restricciones | Se comprueban altas y ediciones, relaciones, precisión y rangos. Se probaron los CHECK con escrituras directas en MySQL y la protección del último administrador con conexiones concurrentes. |

## Recorrido de tres minutos

Preparar la cuenta administradora o los perfiles de registro, evaluación y consulta del historial. Tener a mano la oferta original y la fuente de la corrección. En una demostración con datos ficticios, utilizar la base de pruebas y rotular los datos como tales.

1. **0:00–0:45.** Iniciar sesión y abrir **Alternativas → Nueva alternativa**. Como la instalación está vacía, registrar el equipo y sus supuestos documentados. En su ficha, abrir **Agregar cotización**.
2. **0:45–1:25.** Introducir el código, proveedor, precio, fuente y fecha del documento. Adjuntar la evidencia, guardar y pulsar **Ver evidencia**. Contrastar el importe del registro con el documento.
3. **1:25–2:10.** En la fila de esa cotización, pulsar **Evaluar**. Leer el código de alternativa, el de cotización, la inversión y la vida útil. Introducir una TMAR y recalcular. El resultado identifica la tasa como introducida por el usuario.
4. **2:10–3:00.** Volver a la ficha y pulsar **Editar cotización**. Corregir el precio según la fuente. Dejar vacío el campo de archivo si la evidencia sigue siendo válida. En **Usuarios y roles → Historial**, localizar el código y comparar precio anterior, nuevo, autor y fecha.

## Decisiones del equipo

Quedan por documentar la TMAR institucional, el tratamiento fiscal, los supuestos de mantenimiento y reventa y la vigencia de cada oferta real. El formulario conserva la evidencia opcional y muestra cuántos proveedores distintos hay. Corresponde a ASEIS decidir si la evaluación debe bloquearse por falta de archivo o por disponer de menos de dos proveedores. La instalación revisada carecía de ofertas y adjuntos para contrastar un precio comercial real.
