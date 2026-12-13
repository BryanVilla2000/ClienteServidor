# 🥗 Módulo: Gestionar Alimentación - Dieta Semanal (Grupo #4)

Módulo agregado al Sistema de Gestión de Gimnasio **sin romper el estilo
arquitectónico Cliente-Servidor** ni el patrón MVC del proyecto.

## Funcionalidades

| Funcionalidad | Acción (`controller=diet`) | Método HTTP |
|---|---|---|
| Listar planes de dieta | `index` | GET |
| Crear plan (miembro, objetivo, fecha de inicio, meta de kcal/día) | `create` / `store` | GET / POST |
| Ver la **dieta semanal** (Lunes→Domingo × Desayuno, Media mañana, Almuerzo, Merienda, Cena) con totales diarios de kcal y macronutrientes | `show` | GET |
| Editar / desactivar plan | `edit` / `update` | GET / POST |
| Eliminar plan (borra sus comidas en cascada) | `delete` | GET |
| Agregar comida a un día (clic en `+` de la celda) | `createMeal` / `storeMeal` | GET / POST |
| Editar comida | `editMeal` / `updateMeal` | GET / POST |
| Eliminar comida | `deleteMeal` | GET |

Si un día supera la meta de calorías del plan, el total se resalta en rojo.

## Archivos del módulo

```
database/schema.sql          → tablas diet_plans y diet_meals (+ datos de ejemplo)
models/Diet.php              → MODELO: planes de dieta
models/DietMeal.php          → MODELO: comidas + armado de la matriz semanal
models/DietValidator.php     → Validación del SERVIDOR (lista blanca)
controllers/DietController.php → CONTROLADOR
views/diets/*.php            → VISTAS
public/index.php             → ruta 'diet' => DietController
views/layouts/header.php     → enlace "Alimentación" en el menú
tests/DietValidatorTest.php  → pruebas unitarias (PHPUnit, 14 pruebas)
```

## Flujo Cliente-Servidor

```
NODO 1 - CLIENTE (navegador + Nginx)          NODO 2 - SERVIDOR (Apache + PHP + PostgreSQL)
 cliente/public/index.html  ── HTTP GET/POST ──►  public/index.php (router)
 cliente/public/assets/js/client.js                └► DietController → Diet / DietMeal → PostgreSQL
             ◄────────────── HTML ──────────────────┘  views/diets/*.php
```

## Seguridad aplicada en el módulo

- **SQL Injection:** el 100 % de las consultas usa `prepare()` + parámetros enlazados; IDs convertidos a `int`.
- **XSS:** toda salida en las vistas pasa por `htmlspecialchars()` (0 salidas sin sanitizar).
- **Validación en el SERVIDOR con listas blancas:** objetivo, día (1–7), tipo de comida, estado, rangos de kcal y macros, fechas reales, longitudes máximas.
- **Integridad:** `CHECK`, `FOREIGN KEY ... ON DELETE CASCADE` y `UNIQUE (plan, día, comida)` en la BD; el servidor además verifica que el miembro exista y que no se repita la comida.
- **Métodos HTTP:** las acciones de escritura (`store`, `update`, `storeMeal`, `updateMeal`) responden **405** si no llegan por POST.
- **Router endurecido:** `is_callable()` impide invocar métodos privados desde la URL y el nombre de acción se escapa al mostrar errores (antes era XSS reflejado).
- **Configuración:** credenciales de BD por variables de entorno (`DB_HOST`, `DB_USER`, `DB_PASS`...) con los valores por defecto originales.

## Ejecutar la simulación de DOS NODOS (Docker)

```bash
docker compose up -d --build
```

| Nodo | Contenedor | IP en la red `gimnasio_net` | Acceso |
|---|---|---|---|
| NODO 1 - CLIENTE (Nginx, solo HTML/CSS/JS) | `gimnasio-cliente` | **172.28.0.10** | http://localhost:8080 |
| NODO 2 - SERVIDOR (Apache + PHP MVC) | `gimnasio-servidor` | **172.28.0.20** | http://localhost:8081 |
| BD del SERVIDOR (PostgreSQL) | `gimnasio-db` | 172.28.0.30 | solo red interna |

El navegador abre el CLIENTE; el CLIENTE envía cada petición `/api/...` por la red al SERVIDOR.
Evidencia de la comunicación entre nodos:

```bash
docker network inspect gimnasio_gimnasio_net --format '{{range .Containers}}{{.Name}} {{.IPv4Address}}{{"\n"}}{{end}}'
docker logs -f gimnasio-servidor     # [NODO 2 SERVIDOR] peticion desde 172.28.0.10 ...
```

Detener: `docker compose down` (agregar `-v` para borrar también los datos).

### Despliegue en dos máquinas reales
Siguen funcionando `deploy-servidor.sh <IP_CLIENTE>` y `deploy-cliente.sh <IP_SERVIDOR>`
(ver `DESPLIEGUE_DOS_NODOS.md`). El cliente ahora se toma de `cliente/public/`.

## Pruebas y pipeline

```bash
composer install
./vendor/bin/phpunit          # 14 pruebas del módulo
./run-pipeline.sh             # pipeline DevSecOps local
```
