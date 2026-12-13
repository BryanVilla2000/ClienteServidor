# Módulos del Gimnasio: Servicios, Casilleros, Rutinas, Accesos y Productos

Funcionalidades agregadas **sin romper el estilo arquitectónico Cliente-Servidor** ni el patrón MVC del proyecto
(el módulo de Alimentación - Dieta Semanal está documentado en [MODULO_ALIMENTACION.md](MODULO_ALIMENTACION.md)).

| Módulo | Ruta (`?controller=`) | Qué hace |
|---|---|---|
| Servicios | `service` | Catálogo de servicios (entrenamiento personal, nutrición, fisioterapia, spa, evaluación) con precio, duración y estado. |
| Gestionar casilleros | `locker` | Alta de casilleros por zona y tamaño; **asignar** a un miembro hasta una fecha, **liberar**, poner en mantenimiento. |
| Gestionar rutinas de ejercicios | `routine` | Rutina por miembro (objetivo, nivel, días/semana) con **vista semanal** de ejercicios: series, repeticiones, peso y descanso. |
| Gestionar accesos | `access` | Registro de **entradas y salidas**. El **servidor decide** si el acceso se permite y deja todo en una bitácora. |
| Gestionar productos gym | `product` | Inventario (SKU, categoría, precio, stock, stock mínimo), **ventas** que descuentan stock e historial de ventas. |

## Cliente-Servidor (2 nodos)

```
NAVEGADOR ──► NODO 1 CLIENTE 172.28.0.10 (Nginx: HTML/CSS/JS) ──/api──► NODO 2 SERVIDOR 172.28.0.20 (Apache + PHP MVC) ──► PostgreSQL 172.28.0.30
```

- El **cliente** solo muestra el menú y envía peticiones HTTP (`fetch`) con GET (consultar) y POST (guardar).
- El **servidor** valida, aplica las reglas de negocio, consulta la base de datos y responde HTML.
- Ninguna regla vive en el cliente: precio de una venta, si hay stock, si un acceso se permite o si un casillero está libre los decide el **Nodo 2**.

```bash
docker compose up -d --build          # Cliente: http://localhost:8080
docker logs -f gimnasio-servidor      # Ver que cada petición llega "desde 172.28.0.10"
```

## Archivos (MVC)

| Capa | Archivos |
|---|---|
| Modelo (datos) | `models/Service.php`, `Locker.php`, `Routine.php`, `Access.php`, `Product.php` |
| Modelo (reglas/validación, sin BD) | `models/Validator.php` (reglas compartidas), `ServiceValidator.php`, `LockerValidator.php`, `RoutineValidator.php`, `AccessValidator.php`, `ProductValidator.php` |
| Controlador | `controllers/BaseController.php` (POST obligatorio, redirección, render), `ServiceController.php`, `LockerController.php`, `RoutineController.php`, `AccessController.php`, `ProductController.php` |
| Vista | `views/services/`, `views/lockers/`, `views/routines/`, `views/access/`, `views/products/`, `views/layouts/form_helpers.php` |
| Base de datos | `database/schema.sql`: `services`, `lockers`, `routines`, `routine_exercises`, `access_logs`, `products`, `product_sales` (+ datos de ejemplo) |
| Pruebas | `tests/ModulosGimnasioTest.php` |

También se agregaron las rutas en `public/index.php`, los enlaces del menú en `views/layouts/header.php` y en el cliente
(`cliente/public/index.html`), y el soporte de formularios GET (filtro por fecha) en `cliente/public/assets/js/client.js`.

## Reglas de negocio (en el servidor)

**Casilleros**
- Código con formato `LETRA-NÚMERO` (ej. `A-01`) y único.
- Solo se asigna un casillero **disponible**, a un miembro **activo** que **no tenga otro casillero**, y hasta una fecha entre hoy y un año.
- El estado *Ocupado* solo cambia al asignar o liberar; un casillero ocupado no se puede eliminar.
- La asignación usa `UPDATE ... WHERE status = 'available'`: si dos personas asignan el mismo casillero a la vez, solo una lo consigue.

**Rutinas**
- Objetivo, nivel y grupo muscular de una lista blanca; series 1-10, repeticiones 1-100, descanso 0-600 s, peso opcional 0-500 kg.
- Al editar un ejercicio, la rutina se toma de la base de datos (no se puede mover a la rutina de otro miembro desde el cliente).

**Accesos**
- El cliente solo envía *miembro* y *método* (tarjeta, QR, manual).
- El servidor **niega** el acceso si el miembro está inactivo/suspendido, si no tiene pagos, o si su membresía venció
  (último pago + duración del tipo de membresía, del módulo **Pagos**). El intento denegado también queda registrado.
- No se permite una segunda entrada de alguien que ya está dentro; la salida se registra una sola vez.
- La bitácora **no se edita ni se elimina** (auditoría).

**Productos**
- SKU único (`A-Z`, `0-9`, `-`), precio > 0, stock y stock mínimo ≥ 0; se marca **Stock bajo** cuando `stock ≤ mínimo`.
- La venta toma el **precio de la base de datos** (se ignora cualquier precio que mande el cliente) y descuenta stock en una
  **transacción** con `SELECT ... FOR UPDATE`, así dos ventas simultáneas no dejan stock negativo.
- Un producto con ventas no se puede eliminar (se puede desactivar).

## Seguridad (DevSecOps)

- **Inyección SQL:** 100 % de las consultas con `prepare()` + parámetros; IDs validados como enteros positivos.
- **XSS:** toda salida en las vistas pasa por `htmlspecialchars()` (los ayudantes de formularios también).
- **Lista blanca:** categorías, zonas, niveles, métodos y estados se aceptan solo si están en la lista del servidor.
- **Restricciones en la BD:** `CHECK`, `UNIQUE`, claves foráneas e índice único parcial (un casillero por miembro), como segunda barrera.
- **Métodos HTTP:** las acciones que guardan datos solo aceptan **POST** (GET responde `405`).
- **Router:** los métodos internos (`protected`/`private`) y los mágicos (`__construct`) no se pueden invocar desde la URL.

## Pruebas

```bash
./vendor/bin/phpunit      # OK (28 tests, 108 assertions): Alimentación + los 5 módulos nuevos
```

Las pruebas cubren valores válidos, campos vacíos, rangos, intentos de inyección (`1 OR 1=1; DROP TABLE...`),
decisiones de acceso (activo/vencido/sin pago/suspendido), asignación de casilleros, stock y agrupación semanal de rutinas.
