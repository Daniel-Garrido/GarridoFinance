# GarridoFinance

Aplicación web de finanzas personales hecha con Laravel 12. Registra tus cuentas, ingresos, gastos y transferencias, y te muestra en un solo panel cuánto tienes, en qué gastas y cómo cambian tus finanzas mes a mes. Funciona en escritorio y en celular, con modo claro y oscuro.

![Dashboard de GarridoFinance](docs/screenshots/dashboard.png)

---

## ¿Qué resuelve?

Llevar las finanzas en hojas de cálculo o en notas sueltas hace difícil saber cuánto dinero hay realmente en cada cuenta y a dónde se va cada mes. GarridoFinance concentra todos los movimientos en un solo lugar y calcula el resto:

- **Saldo real de cada cuenta**: efectivo, banco, tarjeta o ahorro. Se actualiza solo con cada movimiento y, si no coincide con tu dinero real, puedes corregirlo al editar la cuenta.
- **Ingresos y gastos por periodo**: semana, mes o año, con gráficas por mes y por categoría.
- **Transferencias entre cuentas propias** (por ejemplo, del banco al ahorro), sin que cuenten como ingreso o gasto.
- **Historial importable desde Excel**, para empezar con los datos que ya tienes.

Está pensada para una persona que quiere controlar su dinero sin depender de una app bancaria. Los montos están en pesos mexicanos (MXN) y las fechas en español.

## Funcionalidades

| Módulo | Qué permite |
| --- | --- |
| **Dashboard** | Totales del año y resumen del periodo elegido (semana, mes o año); gráficas de ingresos y gastos por mes y por categoría; comparativa anual; últimas 10 transacciones y saldo de cada cuenta. |
| **Cuentas** | Cuentas de tipo efectivo, banco, tarjeta o ahorro, con su saldo actual y el saldo total de todas. Al crear o editar una cuenta puedes escribir cuánto dinero tiene. |
| **Categorías** | Categorías de ingreso y de gasto, con filtro por tipo. |
| **Métodos de pago** | Crédito, débito, efectivo, transferencia u otros. |
| **Transacciones** | Ingresos y gastos con cuenta, categoría, método de pago y descripción. Filtros por tipo, categoría y periodo, y búsqueda. La lista también muestra las transferencias, y desde ahí se pueden crear, editar y eliminar. |
| **Transferencias** | Movimientos de dinero entre dos cuentas propias, con filtro por periodo y búsqueda. |
| **Perfil** | Datos personales, cambio de contraseña, foto de perfil, resumen de la cuenta y eliminación de la cuenta. |
| **Acceso** | Inicio de sesión con un límite de 5 intentos por minuto. El registro está cerrado por defecto (ver [Crear tu usuario](#crear-tu-usuario)). |

Todos los listados tienen paginación, conservan los filtros al cambiar de página y usan ventanas modales para crear, editar y eliminar sin salir de la pantalla.

**Protección de datos:**

- Cada usuario solo puede ver, editar y eliminar sus propios registros.
- Una cuenta, categoría o método de pago con movimientos no se puede eliminar. La app sugiere desactivarlo para ocultarlo sin perder el historial.

### Capturas

| Transacciones | Transferencias |
| --- | --- |
| ![Transacciones](docs/screenshots/transacciones.png) | ![Transferencias](docs/screenshots/transferencias.png) |
| **Cuentas** | **Categorías** |
| ![Cuentas](docs/screenshots/cuentas.png) | ![Categorías](docs/screenshots/categorias.png) |
| **Métodos de pago** | **Perfil** |
| ![Métodos de pago](docs/screenshots/metodos-pago.png) | ![Perfil](docs/screenshots/perfil.png) |
| **Modo oscuro** | **Inicio de sesión** |
| ![Dashboard en modo oscuro](docs/screenshots/dashboard-oscuro.png) | ![Inicio de sesión](docs/screenshots/login.png) |

**En el celular**, el menú lateral se desliza, los filtros se compactan y las tablas se vuelven filas desplegables:

| Dashboard | Transacciones (modo oscuro) |
| --- | --- |
| <img src="docs/screenshots/movil-dashboard.png" alt="Dashboard en celular" width="300"> | <img src="docs/screenshots/movil-transacciones.png" alt="Transacciones en celular" width="300"> |

> Las capturas usan un usuario de prueba con datos inventados.

---

## Stack tecnológico

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Autenticación | Laravel Fortify |
| Base de datos | MySQL 8 / MariaDB 10.4+ |
| Vistas | Blade, Bootstrap 5.3, Bootstrap Icons y Phosphor Icons (CDN) |
| Gráficas | Chart.js 4.6.2 (CDN, versión fija) |
| Fechas | Carbon (en español, zona horaria `America/Mexico_City`) |
| Importación | PhpSpreadsheet |
| Pruebas | PHPUnit con SQLite en memoria |

Es un monolito Laravel que renderiza todo en el servidor con Blade, sin API ni framework de JavaScript. Los estilos y scripts propios están en `public/css` y `public/js` y se cargan directamente, así que **no hace falta compilar assets**. Vite y Tailwind vienen configurados por Laravel, pero no se usan.

## Cómo funciona

- **Multiusuario**: todas las tablas de negocio tienen `user_id`, y cada consulta filtra por el usuario autenticado. Editar y eliminar pasan por una Policy por modelo: si el registro es de otro usuario, la respuesta es 404.
- **Libro de movimientos**: el saldo actual no se guarda en la base de datos. Cada vez que se consulta se calcula con el saldo inicial de la cuenta y sus movimientos:

  ```
  saldo = saldo inicial + ingresos − gastos + transferencias recibidas − transferencias enviadas
  ```

- **Saldo editable**: el formulario de cuentas muestra el saldo actual. Si escribes otro monto, la app ajusta el saldo inicial (`accounts.opening_balance`) para que la cuenta quede en esa cantidad. No crea ningún ingreso ni gasto.
- **Orden de las cuentas**: se muestran según `accounts.position` en toda la app. Las que no tienen posición van al final, por nombre. Por ahora se cambia en la base de datos.
- **Transferencias en Transacciones**: se mezclan por fecha con los ingresos y gastos. No tienen tipo ni categoría, así que no aparecen al usar esos filtros.

- **Validación de pertenencia**: una transacción o transferencia solo acepta cuentas, categorías y métodos de pago del mismo usuario. La categoría debe coincidir con el tipo de movimiento (ingreso o gasto). El monto va de 0.01 a 9,999,999,999.99.
- **Borrado protegido**: las llaves foráneas de `transactions` y `transfers` usan `restrict`, así que la base de datos tampoco permite borrar un catálogo con movimientos. Eliminar el usuario sí borra todos sus datos.
- **Catálogos inactivos**: al crear un movimiento solo se ofrecen cuentas, categorías y métodos activos. Al editarlo también aparecen los inactivos, para no perder el valor guardado.
- **Una vista por módulo**: crear, editar y eliminar se hacen en modales dentro del listado. Si una validación falla, el modal se vuelve a abrir con los datos y el error en cada campo.
- **Modo oscuro**: se activa con el botón de luna/sol del header y se recuerda en el navegador (`localStorage`).

### Modelo de datos

```
users ─┬─ accounts ─────────┬─ transactions (ingreso / gasto)
       ├─ categories ───────┤
       ├─ payment_methods ──┘
       └─ transfers (cuenta origen → cuenta destino)
```

| Tabla | Rol |
| --- | --- |
| `users` | Dueño de todos los datos |
| `accounts` | Dónde está el dinero: efectivo, banco, tarjeta o ahorro |
| `categories` | Clasificación de ingresos y gastos |
| `payment_methods` | Con qué se pagó |
| `transactions` | Ingresos y gastos |
| `transfers` | Movimientos entre dos cuentas propias |

## Estructura del proyecto

```
app/
├── Actions/Fortify/          # Registro, perfil y contraseña
├── Console/Commands/         # Comando import:transactions
├── Http/Controllers/         # Un controlador por módulo
├── Models/                   # Modelos y trait HasMovementDate (fechas y filtro por periodo)
└── Policies/                 # Quién puede editar y eliminar cada registro
database/migrations/          # Tablas de la app
public/
├── css/                      # Estilos: style, dashboard, components, dark y uno por vista
└── js/                       # Gráficas, filtros, formularios y filas desplegables en móvil
resources/views/
├── layouts/app.blade.php     # Header, menú lateral y contenido
├── components/               # Paginación, filtros, avatar, tarjetas, gráficas
└── <módulo>/index.blade.php  # Una vista por módulo
routes/web.php                # Rutas propias (las de Fortify se registran solas)
tests/Feature/                # Pruebas de permisos, borrado, filtros y pantallas
docs/screenshots/             # Capturas del README
```

---

## Instalación

### Requisitos

- PHP 8.2 o superior con las extensiones `pdo_mysql`, `mbstring`, `fileinfo`, `gd` y `zip`
- MySQL 8 o MariaDB 10.4+ (por ejemplo, con XAMPP)
- Composer 2

### Pasos

```bash
# 1. Clonar e instalar dependencias
git clone https://github.com/Daniel-Garrido/GarridoFinance.git
cd GarridoFinance
composer install

# 2. Configurar el entorno
cp .env.example .env
php artisan key:generate
```

3. Crea una base de datos vacía (por defecto `sistemafiannzaspersonales`, con cotejamiento `utf8mb4_unicode_ci`) y ajusta las variables `DB_*` del `.env`.

```bash
# 4. Crear las tablas
php artisan migrate

# 5. Enlace público para las fotos de perfil
php artisan storage:link

# 6. Levantar el servidor
php artisan serve
```

> No uses `php artisan migrate --seed`: el `DatabaseSeeder` todavía depende de factories que no existen.

### Crear tu usuario

La app está pensada para un solo usuario, así que el registro está cerrado por defecto:

1. Pon `REGISTRATION_ENABLED=true` en el `.env`.
2. Abre `/register` y crea tu usuario.
3. Vuelve a poner `REGISTRATION_ENABLED=false`. Si usas `php artisan config:cache`, ejecútalo de nuevo después de cada cambio.

Tampoco hay recuperación de contraseña por correo. Si la olvidas, cámbiala desde el servidor:

```bash
php artisan tinker --execute="App\Models\User::where('email', 'tu@correo.com')->first()->update(['password' => bcrypt('NuevaContraseña')]);"
```

### Variables de entorno relevantes

| Variable | Valor por defecto | Nota |
| --- | --- | --- |
| `DB_DATABASE` | `sistemafiannzaspersonales` | Nombre de la base de datos |
| `REGISTRATION_ENABLED` | `false` | Ábrelo solo para crear tu usuario |
| `SESSION_DRIVER` | `database` | Se usa para mostrar el último acceso en el perfil |
| `CACHE_STORE` | `database` | Guarda el límite de intentos de inicio de sesión |
| `APP_DEBUG` | `true` | Cámbialo a `false` en producción |

## Importar movimientos desde Excel

El comando `import:transactions` carga un histórico desde un archivo `.xlsx` y crea las cuentas y categorías que falten.

```bash
# Probar sin guardar nada
php artisan import:transactions ruta/al/archivo.xlsx --dry-run

# Importar para un usuario concreto (por defecto, el primero)
php artisan import:transactions ruta/al/archivo.xlsx --user_id=1
```

El archivo se lee desde su hoja activa, y la primera fila debe ser el encabezado:

| Columna | Ejemplo | Interpretación |
| --- | --- | --- |
| Fecha | `31/10/2026` | Formato `d/m/Y` |
| Tipo | `Gasto`, `Ingreso`, `Transferencia` | Las transferencias van a su propia tabla |
| Categoría | `Restaurante` | Se busca o se crea; vacía → "Otros" |
| Detalles | `Cena con amigos` | Descripción |
| Cuenta | `Efectivo` o `Banco > Ahorro` | En transferencias, origen y destino separados por `>` |
| Monto | `2,500.00` | Se ignoran las comas de miles |

Toda la importación corre en una sola transacción: si una fila falla, no se guarda nada. El comando no detecta duplicados, así que importar dos veces el mismo archivo duplica los movimientos.

El Excel solo trae movimientos, no el dinero que ya tenías antes del primero. Después de importar, edita cada cuenta y escribe su saldo real. Si una transferencia no trae cuenta destino, se registra hacia una cuenta llamada "Cuenta eliminada".

> La carpeta `REPORTES/` y los archivos `.xlsx` están en `.gitignore` para que tus reportes no se suban al repositorio.

## Pruebas

```bash
php artisan test
```

Las pruebas usan SQLite en memoria, así que no tocan tu base de datos. Cubren:
- que nadie pueda editar o eliminar registros de otro usuario;
- el borrado protegido de catálogos con movimientos;
- los filtros del Dashboard;
- el monto máximo;
- el saldo editable y el orden de las cuentas;
- las transferencias dentro de Transacciones;
- el registro cerrado;
- que cada pantalla cargue con datos.

## Comandos útiles

| Comando | Para qué |
| --- | --- |
| `php artisan test` | Ejecuta las pruebas |
| `php artisan route:list --except-vendor` | Lista las rutas propias |
| `php artisan view:clear` | Limpia las vistas compiladas si un cambio de Blade no se refleja |
| `php artisan migrate:fresh` | Borra y vuelve a crear todas las tablas (**se pierden todos los datos**) |
| `vendor/bin/pint` | Da formato al código PHP |

---

## Estado del proyecto

**La V1 está terminada.** Tiene toda la funcionalidad principal, el diseño final en escritorio y celular, y la seguridad necesaria para publicarse:

- [x] Comprobar que el registro pertenece al usuario al editar y eliminar
- [x] Evitar que borrar una cuenta, categoría o método de pago elimine sus movimientos
- [x] Limitar las rutas a las que tienen pantalla
- [x] Registro cerrado y sin recuperación por correo (app de un solo usuario)
- [x] Dependencias actualizadas, sin alertas de `composer audit`
- [x] Diseño responsivo y modo oscuro

**Siguiente paso:** publicar la app en un hosting.

**Después de la V1:**
- pantalla de ajustes (moneda, idioma, formato de fecha);
- mensajes de validación de Laravel en español;
- páginas de error propias;
- verificación en dos pasos;
- exportación a CSV;
- presupuestos por categoría con alertas.

## Autor

**Daniel Garrido** · [GitHub](https://github.com/Daniel-Garrido) · [Repositorio](https://github.com/Daniel-Garrido/GarridoFinance)

## Licencia

Distribuido bajo la licencia [MIT](https://opensource.org/licenses/MIT).
