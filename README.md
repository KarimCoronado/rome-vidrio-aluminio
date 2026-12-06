# ROME Vidrio y Aluminio

Sitio web y sistema de cotizaciones de **ROME Vidrio y Aluminio**, un taller de vidrio, espejos, aluminio y policarbonato. Es el proyecto final de la materia y, al mismo tiempo, el sitio real del negocio.

> Estado del proyecto: **6 de diciembre de 2026** · más de 390 pruebas automatizadas en verde · rama de trabajo `nucleo`, rama estable `main`.

## Qué es ROME y qué problema resuelve

El taller recibía los pedidos por mensajes sueltos: el cliente describía lo que quería, alguien del taller calculaba el precio a mano y la conversación se perdía entre otros chats. Eso provocaba tres problemas:

1. **Cotizar tardaba**: cada pedido esperaba a que alguien hiciera la cuenta.
2. **No quedaba registro**: no había forma de saber qué había pedido cada cliente ni qué se le respondió.
3. **Errores de cálculo**: el precio dependía de quién hacía la cuenta ese día.

El sistema resuelve esto con dos caras:

- **Para el cliente**: un sitio público con el catálogo y los trabajos reales del taller, y una cuenta desde la que pide cotizaciones. En espejos, marcos con doble cristal y policarbonato ve un **precio sugerido al momento**. Los demás productos (mosquiteros, puertas y canceles de baño, ventanas) se piden con notas y medidas aproximadas, y el taller pone el precio.
- **Para el taller**: un panel de administración donde ve todas las cotizaciones, confirma o corrige los precios, responde al cliente y conserva el historial, incluidas las cotizaciones que el cliente canceló.

Cada vez que se manda o se responde una cotización, el sistema envía los correos correspondientes.

## Tecnologías

| Parte | Herramienta |
|---|---|
| Lenguaje y framework | PHP 8.3 o superior, Laravel 13 |
| Autenticación | Laravel Breeze (Blade) con verificación de correo |
| Interfaz | Blade, Alpine.js, Tailwind CSS 3, Vite |
| Base de datos | MySQL en desarrollo (Laragon), SQLite en memoria en las pruebas |
| Pruebas | PHPUnit 12 |
| Entorno local | Laragon (MySQL) y Herd (sitio `rome-vidrio.test`) |

No se usan servicios de pago: todo el software es libre o gratuito.

## Instalación y configuración

Requisitos: PHP 8.3 o superior, Composer, Node.js con npm y una base de datos (MySQL o SQLite).

```bash
git clone https://github.com/KarimCoronado/rome-vidrio-aluminio.git
cd rome-vidrio-aluminio
git checkout nucleo

composer install
cp .env.example .env          # en PowerShell: copy .env.example .env
php artisan key:generate
```

### 1. Base de datos

El archivo `.env.example` viene con SQLite. Elige una de las dos opciones:

**MySQL (la que se usa en desarrollo).** Crea una base vacía, por ejemplo `rome_vidrio`, y edita estas líneas del `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rome_vidrio
DB_USERNAME=root
DB_PASSWORD=
```

**SQLite.** No necesita servidor: crea el archivo vacío `database/database.sqlite` y deja `DB_CONNECTION=sqlite`.

### 2. Tablas y datos iniciales

```bash
php artisan migrate --seed
```

`--seed` crea el administrador inicial, los tipos de material (Vidrio, Espejo, Aluminio, Policarbonato, Acrílico) y el catálogo de materiales con los precios por m² del taller.

### 3. Estilos y arranque

```bash
npm install
npm run build        # una vez; usa "npm run dev" mientras desarrollas la interfaz
php artisan serve    # o abre rome-vidrio.test si usas Herd
```

### Variables del `.env` que importan

| Variable | Para qué sirve |
|---|---|
| `APP_URL` | Dirección del sitio. Los enlaces dentro de los correos se construyen con ella. |
| `DB_*` | Conexión a la base de datos. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Datos del administrador inicial. **Obligatorias en producción.** |
| `MAIL_MAILER` | `log` en desarrollo (los correos se escriben en `storage/logs/laravel.log`); `smtp` para enviarlos de verdad. |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Datos del servidor SMTP cuando `MAIL_MAILER=smtp`. |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Remitente de los correos. |
| `QUEUE_CONNECTION` | `sync` envía los correos al instante; `database` los pone en cola y requiere `php artisan queue:work`. |

El archivo `.env` es local y está en `.gitignore`: nunca se sube al repositorio. `.env.example` es solo la plantilla.

## Cómo crear el administrador

El administrador lo crea `AdminSeeder` (se ejecuta con `php artisan migrate --seed`):

- **En producción** hay que definir `ADMIN_EMAIL` y `ADMIN_PASSWORD` en el `.env` antes de sembrar. Si faltan, el seeder se detiene con un error en lugar de crear una cuenta con datos conocidos.
- **En desarrollo**, si no defines esas variables, crea la cuenta local `admin@rome.test` con la contraseña `password`. Es solo para trabajar en tu máquina: cámbiala o define tus propias variables.
- El seeder se puede ejecutar de nuevo sin riesgo: no pisa el nombre ni la contraseña de una cuenta que ya existe.
- Para volver administrador a un usuario ya registrado (el campo `role` no se puede asignar desde ningún formulario, a propósito):

```bash
php artisan tinker --execute="App\Models\User::where('email', 'correo@ejemplo.com')->firstOrFail()->forceFill(['role' => 'admin'])->save();"
```

## Migraciones y pruebas

```bash
php artisan migrate            # aplica las migraciones pendientes
php artisan migrate:fresh --seed   # reconstruye todo desde cero (borra los datos)
php artisan test               # o: composer test
```

Las pruebas usan SQLite en memoria y correo de prueba (`MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`), así que **no tocan tu base de datos ni envían correos**, sin importar lo que tengas en el `.env`.

## Estructura del proyecto

```
app/
  Http/
    Controllers/        Público, cotizaciones del cliente, perfil y autenticación
      Admin/            Materiales, tipos de material y cotizaciones del taller
    Requests/           Validación (FormRequest) de cada formulario
  Mail/                 Correos de cotizaciones y de bienvenida
  Listeners/            Bienvenida al confirmar el correo
  Models/               User, Material, MaterialType, Quote, QuoteLine, Image
  Notifications/        Correos de cuenta (confirmar correo, restablecer contraseña)
  Policies/             QuotePolicy: quién puede ver, revisar o cancelar una cotización
  Services/             Cotizador (matemática de precios), CotizacionService,
                        RevisionCotizacion, AvisosDeCotizacion, Catalogo
config/
  catalogo.php          Categorías, formas, tonos de marco y reglas por producto
  precios.php           Instalación, líneas de marco y precio mínimo
  negocio.php           Datos del taller y textos de las cotizaciones
database/
  migrations/           Tablas
  seeders/              Administrador, tipos de material y catálogo
  factories/            Datos de prueba
resources/views/
  admin/                Panel del taller
  quotes/               Cotizaciones del cliente
  tienda/, inicio       Sitio público
  mail/                 Correos (HTML y texto)
routes/web.php          Rutas públicas, de cliente y de administración
tests/                  Pruebas de funcionalidad y unitarias
```

### Cómo se calcula el precio sugerido

Las reglas viven en archivos de configuración, no dentro del código, para que el taller pueda cambiarlas sin tocar la lógica. Todos los precios están en pesos y **no incluyen IVA**.

| Regla | Valor |
|---|---|
| Espejos y vidrios | Precio por m² de cada material (tabla `materials`) |
| Marco con doble cristal | Perímetro + 12 cm; línea económica $90/ml, semi de lujo $130/ml |
| Policarbonato | $400/m² |
| Instalación | $150 por m² instalado |
| Precio mínimo | Ninguna pieza cuesta menos de $50 |
| Medidas | De 10 × 10 cm a 180 × 300 cm |
| Formas | Cuadrado, rectángulo, media luna y círculo (según el producto) |

El servidor calcula el precio con enteros en centavos (sin errores de redondeo) y **nunca acepta un precio enviado desde el formulario**. El precio es sugerido: el taller lo confirma antes de fabricar.

## Funcionalidades

### Implementadas

- **Sitio público**: portada, tienda por categorías, galería con fotos reales de los trabajos del taller, modo claro y oscuro, diseño adaptable a celular.
- **Cuentas**: registro, inicio de sesión, recuperación de contraseña, confirmación de correo obligatoria, perfil (editar datos, cambiar contraseña, eliminar cuenta con restricciones). Roles `cliente` y `admin`.
- **Cotizaciones del cliente**: varias líneas por cotización (hasta 10), cálculo automático para espejos, marcos y policarbonato, productos con asesor, listado, detalle y cancelación.
- **Panel del taller**: tarjetas de resumen, filtro por estado, búsqueda por cliente o folio, revisión con precios confirmados, mensaje de respuesta y cambio de estado. Las cotizaciones canceladas por el cliente siguen visibles para el taller, solo en lectura.
- **Catálogo de materiales (CRUD completo)**: alta, edición, detalle y baja de materiales, con borrado lógico.
- **Tipos de material (CRUD completo)**: alta, edición, detalle y baja. El nombre es único; los tipos que usa el cotizador (Vidrio, Espejo y Policarbonato) no se renombran ni se eliminan, y un tipo con materiales tampoco se elimina.
- **Correos** (HTML y texto, en cola, con el diseño de ROME): cotización recibida (cliente), cotización nueva (taller), respuesta del taller, bienvenida, confirmar correo y restablecer contraseña. Si el servidor de correo falla, la cotización se guarda igual.
- **Pruebas**: más de 390 pruebas automatizadas.

### Pendientes (antes de la entrega)

| Pendiente | Estado |
|---|---|
| Fotos privadas en las cotizaciones (hasta 3, JPG o PNG, máximo 2 MB cada una) | Por hacer |
| Pantallas de acceso y registro en español, y mensajes de validación en español | Por hacer |
| Pruebas de integración y repaso de seguridad | Por hacer |
| Exportar la cotización a PDF | Por decidir (requiere una librería nueva) |
| Tareas programadas y trabajos en segundo plano | Por hacer |
| Integración continua (GitHub Actions) | Por hacer |
| Publicación en un servidor, con correo SMTP real | Por hacer |

### Trabajo futuro (después de la entrega)

- Agenda de citas con calendario para el administrador (validando que el domicilio esté en la zona metropolitana de Guadalajara).
- Cotizaciones sin iniciar sesión, enviadas por correo en PDF.
- Lista de precios real del taller, con los productos que hoy se cotizan con asesor.
- Pagos en línea e inventario.

## Mapa para la revisión

| Requisito de la materia | Dónde está |
|---|---|
| Base de datos | `database/migrations` (llaves foráneas, borrado lógico, instantáneas de lo cotizado) y `database/seeders` |
| Autenticación | Breeze, roles y puerta `manage-catalog` en `AppServiceProvider`, `MustVerifyEmail` en `User` |
| Validación | `app/Http/Requests` (`MaterialRequest`, `StoreQuoteRequest`, `UpdateQuoteRequest`...) |
| Interfaz | `resources/views` y `resources/css/app.css` (colores de la marca como variables, modo oscuro) |
| ORM | Modelos con relaciones, *casts*, *scopes* y *factories* |
| CRUD con *Resource Controller* | `Admin\MaterialController` y `Admin\MaterialTypeController` (completos), y `QuoteController` (cliente y taller) |
| Relaciones | Uno a muchos (`User` → `Quote` → `QuoteLine`), muchos a muchos con datos en la tabla intermedia (`Quote` ↔ `Material` mediante `material_quote`) y polimórfica (`Image`) |
| Consultas | Borrado lógico en `Quote` y `Material`; `with`, `withCount` y `whereHas` para evitar consultas repetidas; sin SQL crudo |
| Archivos | Fotos privadas de cotizaciones (pendiente); las fotos del sitio son archivos estáticos |
| Correo | `app/Mail`, `app/Notifications`, `resources/views/mail` |
| Pruebas | `tests/Feature` y `tests/Unit` |

## Seguridad

- Cada acción sobre una cotización pasa por `QuotePolicy`: el cliente solo ve y cancela las suyas; solo el administrador las revisa.
- Las rutas del panel exigen sesión iniciada, correo confirmado y rol de administrador.
- El campo `role` no se puede asignar en masa desde ningún formulario.
- Los precios se calculan en el servidor; el formulario nunca los envía.
- Los textos que escriben clientes y taller se escapan al mostrarse en pantalla y en los correos.
- Las contraseñas se guardan con *hash* y las rutas de formulario llevan protección CSRF (Laravel).

## Licencia

Proyecto académico y sitio comercial de ROME Vidrio y Aluminio. Laravel y sus paquetes se distribuyen bajo licencia MIT.
