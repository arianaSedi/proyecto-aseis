# ASEIS · Interfaz Blade y permisos efectivos

Este documento describe la etapa 4. La portada y los cálculos vigentes se describen en la [verificación económica local](verificacion-economica.md).

La portada conserva la presentación de ASEIS y el objetivo de la inversión. Los proveedores, equipos, precios, cantidades e indicadores históricos del Bloque A se muestran con los dos permisos de consulta de ofertas. Los importes mínimo y máximo son precios de cotización y enlazan a Alternativas. La portada los identifica como referencias del Bloque A. Los resultados calculados se consultan en el módulo económico correspondiente.

## Pantallas corregidas

| Pantalla | Inconsistencia | Corrección |
|---|---|---|
| Menú y portada | La existencia de una ruta bastaba para mostrarla. Se publicaban precios, proveedores y enlaces inaccesibles. | El menú y las tarjetas usan el mismo conjunto de módulos autorizados por los Gates. Cada enlace aparece una vez en el menú. Se omiten las secciones vacías y los destinos pendientes. |
| Portada de una cuenta sin roles | La navegación daba a entender que había módulos disponibles. | Se muestran el nombre, el estado de la sesión, cómo solicitar acceso y el botón de cierre de sesión. |
| Listado y detalle de alternativas | Se ofrecían altas, ediciones y borrados a perfiles de consulta. | Cada control requiere su permiso. El borrado de la alternativa exige ambos permisos de eliminación. |
| Cotizaciones y evidencias | Se ofrecían altas y bajas indiscriminadamente. Faltaba una forma de utilizar la actualización existente. | Cada oferta tiene edición y eliminación independientes. El formulario precargado comparte campos con el alta y envía un PUT al controlador existente. Una edición sin archivo conserva la evidencia. |
| Formularios y acciones con permisos parciales | Cancelar o guardar podía llevar al usuario a una pantalla que respondía 403. | Se vuelve al listado o detalle cuando se puede consultar. En caso contrario, se vuelve a Inicio. Una cuenta con solo alta de alternativas puede iniciar el recorrido desde la portada. |
| Matemática financiera y módulos económicos | Una cuenta de consulta veía el botón Calcular. Los enlaces a otras pantallas omitían permisos de lectura o de cálculo. | La vista de consulta enumera las operaciones. El formulario, los resultados y su JavaScript se renderizan con permiso de cálculo. Los módulos que calculan al abrirse exigen todos los Gates de su GET. |
| Maquetas | Las filas de muestra apuntaban a acciones sobre identificadores de la base real. | La consulta enlaza entre maquetas por código. Los datos de muestra carecen de acciones de escritura. |
| Panel de roles | Podía aparecer Revisar impacto sin permisos seleccionables, o Confirmar cambios tras una revocación. | La vista muestra el formulario si existe un cambio disponible. La confirmación exige las facultades necesarias para los cambios de la vista previa vigente. |

## Destinos y permisos

Todos los permisos de una celda se exigen conjuntamente salvo donde se indique «o». En esta tabla, *lectura de ofertas* significa `alternativas.ver` y `cotizaciones.ver`.

| Pantalla o acción | Método y destino | Permisos y respuesta |
|---|---|---|
| Inicio, acceso y cierre | `GET /`, `GET /login`, `POST /login`, `POST /logout` | Portada pública. Acceso para invitados y cierre para una sesión autenticada con CSRF. |
| Ver alternativas y cotizaciones | `GET /alternativas`, `GET /alternativas/{alternativa}` | Lectura de ofertas. |
| Crear alternativa | `GET /alternativas/create`, `POST /alternativas` | `alternativas.crear`. |
| Editar alternativa | `GET /alternativas/{alternativa}/edit`, `PUT/PATCH /alternativas/{alternativa}` | `alternativas.editar`. |
| Eliminar alternativa y cotizaciones | `DELETE /alternativas/{alternativa}` | `alternativas.eliminar` y `cotizaciones.eliminar`. |
| Agregar cotización | `POST /alternativas/{alternativa}/cotizaciones` | `cotizaciones.crear`. Para ver el formulario dentro del detalle se requiere además lectura de ofertas. |
| Abrir edición de cotización | `GET /cotizaciones/{cotizacion}/editar` | `cotizaciones.ver` y `cotizaciones.editar`, ya que se muestran los datos guardados de la oferta. |
| Actualizar o eliminar cotización | `PUT/PATCH /cotizaciones/{cotizacion}`, `DELETE /cotizaciones/{cotizacion}` | La actualización exige `cotizaciones.editar`. La eliminación exige `cotizaciones.eliminar`. |
| Abrir evidencia | `GET /storage/evidencias/cotizaciones/{archivo}` | `cotizaciones.ver`. Respuesta de archivo protegida. El detalle enlaza cuando existe un archivo asociado. |
| Consultar matemática | `GET /economia/matematica` | `matematica.ver`. |
| Calcular | `POST /economia/matematica/calcular` | `matematica.ver` y `matematica.calcular`. |
| Evaluación y depreciación | `GET /economia/evaluacion`, `GET /economia/depreciacion` | Lectura de ofertas, más `.ver` y `.calcular` del módulo. Cambiar la TMAR o la cotización utiliza el mismo GET. Respuesta Blade. |
| Impuestos y reemplazo | `GET /economia/impuestos`, `GET /economia/reemplazo` | Lectura de ofertas, más `.ver` y `.calcular` del módulo. Ambos devuelven JSON y carecen de vista Blade propia. |
| Maquetas | `GET /maqueta/alternativas`, `/{codigo}`, `/nueva` y `/{codigo}/editar` bajo ese prefijo. `GET /maqueta/evaluacion` y `/maqueta/depreciacion`. | Listado y detalle exigen lectura de ofertas. Nueva y editar exigen la facultad correspondiente de alternativas. Los dos módulos de cálculo exigen los mismos cuatro permisos que sus rutas económicas. |
| Entrada de administración | `GET /admin/panel` | `usuarios.ver`, `usuarios.crear`, `roles.ver` o `permisos.ver`. Redirige a la primera sección autorizada. |
| Cuentas del panel | `GET /admin/panel/usuarios`, `GET /admin/panel/usuarios/{usuario}`, `GET /admin/panel/usuarios/crear`, `POST /admin/panel/usuarios` | Listado, búsqueda y ficha exigen `usuarios.ver`. Formulario y alta exigen `usuarios.crear`. |
| Roles de una cuenta | `POST /admin/panel/usuarios/{usuario}/roles`, `DELETE /admin/panel/usuarios/{usuario}/roles/{rol}` | En la ficha se exige `usuarios.ver`. Cada escritura comprueba `usuarios.asignar_roles` o `usuarios.retirar_roles`, según la acción. |
| Roles, impacto y catálogo | `GET /admin/panel/roles` y `/roles/{rol}` bajo el panel. `POST/GET/DELETE /admin/panel/roles/{rol}/impacto` y `POST /admin/panel/roles/{rol}/confirmar`. `GET /admin/panel/permisos`. | Listado, ficha y recorrido de impacto exigen `roles.ver`. Preparar y confirmar requieren además `roles.asignar_permisos` para altas y `roles.retirar_permisos` para bajas. El catálogo exige `permisos.ver`. |
| Administración JSON | `GET /admin/usuarios`, `/admin/roles`, `/admin/permisos`. `PUT/DELETE /admin/usuarios/{usuario}/roles/{rol}` y `/admin/roles/{rol}/permisos/{permiso}`. | Las consultas devuelven JSON y comprueban la lectura correspondiente. Las asignaciones y retiradas comprueban su permiso específico y responden 204 al completarse. El menú dirige al panel Blade. |

## Verificación

La suite completa en MySQL 8 sobre `aseis_rbac_testing` terminó con 45 pruebas aprobadas y 901 aserciones. Incluyó autenticación, autorización, panel, concurrencia y nueve pruebas nuevas de la interfaz. En SQLite en memoria, los nueve casos de interfaz pasaron con 312 aserciones. Vite compiló los recursos de producción.

| Perfil o caso | Acción | Esperado | Observado | Tipo |
|---|---|---|---|---|
| Invitado | Abrir portada y solicitar una ruta protegida | Portada pública, login en navegador y 401 con JSON | HTML sin precios ni proveedores. Redirección al login y 401 | Automatizada |
| Administrador | Usar panel, evaluación y baja de cotización | Acciones visibles y operativas | Panel y evaluación accesibles. Se eliminan la oferta y su archivo de prueba | Automatizada |
| Registro | Crear y editar alternativas y ofertas. Intentar borrar | Guardar con validación. Borrados ocultos y rechazados | Altas y cambios persistidos. Monto cero rechazado. Evidencia conservada. Ambas bajas devuelven 403 | Automatizada |
| Evaluador | Abrir la misma oferta, la evidencia y los módulos | Consulta y cálculo disponibles. Escrituras protegidas | Evidencia 200, cálculo de interés 24, impuestos y reemplazo en JSON. Escrituras 403 y datos intactos | Automatizada |
| Sin roles | Iniciar sesión, ver la portada y salir | Nombre, explicación y cierre de sesión | Mensaje visible. Tras el cierre, la cookie anterior lleva al login | Automatizada |
| Doble rol | Retirar registro a quien también es evaluador | Una entrada por módulo y conservación de la lectura compartida | Desaparece editar. El detalle y matemática continúan accesibles | Automatizada |
| Permisos parciales | Borrar una alternativa con uno y con ambos permisos | Primer intento denegado, segundo permitido | 403 con las dos ofertas intactas. Con ambos, se elimina la alternativa y sus ofertas | Automatizada |
| Matemática de consulta | Abrir el módulo y enviar un cálculo | Consulta sin formulario hasta conceder cálculo | POST 403. Tras la concesión, el formulario devuelve 15 | Automatizada |
| Edición independiente | Editar una oferta sin alta ni baja | Solo edición y evidencia | El cambio se guarda. Crear y borrar devuelven 403. Si se retira la lectura de alternativas, el editor autorizado vuelve al inicio | Automatizada |
| Revocación con formulario abierto | Quitar edición desde otra sesión y enviar el formulario anterior | 403 sin cambios y actualización de controles en la misma sesión | Dos cookies distintas, confirmación desde el panel, 403 al guardar, valores y evidencia intactos. Al volver al detalle desaparece Editar | Automatizada |
| Recorrido visual | Comparar registro y evaluación en un navegador | Inspección visual de ambas pantallas | El host de acceso al navegador estaba indisponible y la autorización para controlar Brave agotó el tiempo de espera | Pendiente |

## Reproducir con Docker Compose

Desde `proyecto-aseis`, con las dependencias PHP del proyecto instaladas. El primer comando prepara la imagen de aplicación si aún no está disponible. El proyecto Compose de pruebas tiene su propia red y un MySQL con almacenamiento temporal.

```powershell
docker compose build app
docker compose -f tests/compose.yaml up --abort-on-container-exit --exit-code-from pruebas
docker compose -f tests/compose.yaml down
```

Los casos nuevos de interfaz también se pueden ejecutar en SQLite en memoria.

```powershell
docker compose run --rm --no-deps -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test --filter=InterfazPermisosTest
```

## Demostración de dos minutos

Usa una base de demostración con tres cuentas de prueba. Abre tres sesiones independientes, por ejemplo en perfiles distintos del navegador. Deja la misma alternativa abierta con Registro y Evaluación, y el rol de registro abierto en el panel de Administración.

1. **0:00–0:30 · Registro.** En Alternativas, abre el detalle y señala el proveedor, la evidencia, Agregar cotización y Editar cotización. Abre la edición y escribe un nuevo monto sin guardarlo.
2. **0:30–0:55 · Evaluación.** Muestra el detalle de la misma alternativa. Compara el código, proveedor y monto. Abre la evidencia si la oferta tiene archivo. Señala que las opciones de escritura desaparecieron y que Evaluación económica está disponible.
3. **0:55–1:25 · Administración.** En Usuarios y roles → Roles → Encargado de registro, selecciona retirar `cotizaciones.editar`. Pulsa Revisar impacto y confirma el cambio en la base de demostración.
4. **1:25–2:00 · Registro.** Vuelve al formulario que dejaste abierto y pulsa Guardar cotización. Muestra el 403. Abre otra vez el detalle en la misma sesión. Señala el monto original y que Agregar cotización sigue disponible mientras Editar cotización ha desaparecido.

## Archivos

- Navegación y portada — [NavegacionEconomica.php](../app/Support/NavegacionEconomica.php), [sistema.blade.php](../resources/views/layouts/sistema.blade.php), [inicio.blade.php](../resources/views/inicio.blade.php).
- Alternativas — [controlador](../app/Http/Controllers/Economia/AlternativaController.php), [listado](../resources/views/alternativas/index.blade.php), [detalle](../resources/views/alternativas/show.blade.php), [formulario](../resources/views/alternativas/form.blade.php).
- Cotizaciones — [rutas económicas](../routes/economia.php), [controlador](../app/Http/Controllers/Economia/CotizacionController.php), [modelo](../app/Models/Cotizacion.php), [edición](../resources/views/cotizaciones/edit.blade.php), [formulario compartido](../resources/views/cotizaciones/form.blade.php).
- Módulos económicos — [matemática](../resources/views/economia/matematica.blade.php), [evaluación](../resources/views/evaluacion/index.blade.php), [depreciación](../resources/views/depreciacion/index.blade.php).
- Administración — [controlador de impacto](../app/Http/Controllers/ImpactoRolController.php), [ficha de rol](../resources/views/admin/rol.blade.php), [confirmación](../resources/views/admin/impacto.blade.php).
- Verificación — [pruebas de interfaz](../tests/Feature/InterfazPermisosTest.php), [pruebas del panel](../tests/Feature/PanelAdministracionTest.php), [Compose aislado](../tests/compose.yaml).
