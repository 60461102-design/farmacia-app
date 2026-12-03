# Base de datos `farmacia` — diagramas y respaldo

Material listo para mostrarle al profesor. La base real está en **MySQL 8.4.7** (WAMP),
nombre `farmacia`, con **17 tablas** y **12 relaciones**.

## Archivos

| Archivo | Para qué sirve |
|---|---|
| `farmacia-er.png` | Diagrama entidad-relación como imagen (ideal para diapositivas o imprimir). |
| `farmacia-er.svg` | El mismo diagrama en vectorial (no pierde calidad al ampliar). |
| `farmacia-er.html` | Diagrama interactivo/visual; ábrelo en el navegador y usa **Ctrl + P** para exportar a PDF. |
| `farmacia-er.mmd` | Código Mermaid del diagrama (GitHub y editores Markdown lo dibujan solo). |
| `farmacia-esquema.dbml` | Esquema completo para [dbdiagram.io](https://dbdiagram.io): pégalo y exporta el diagrama como quieras. |
| `farmacia.sql` | Respaldo de estructura + datos, listo para importar. **No se sube a GitHub** (contiene datos reales). |

## Ver la base en phpMyAdmin

1. Abre WAMP y espera a que el ícono esté verde.
2. Entra a <http://localhost/phpmyadmin>.
3. Elige la base `farmacia` en la columna izquierda.
4. Pestaña **Diseñador**: ahí aparece el diagrama ER y puedes arrastrar las tablas para ordenarlo.

## Importar el respaldo

Desde phpMyAdmin: base `farmacia` → **Importar** → selecciona `farmacia.sql` → **Continuar**.
O por consola:

```bash
mysql -uroot farmacia < database/diagramas/farmacia.sql
```

> Las contraseñas del respaldo se dejaron con el valor de demostración `12345678`
> para que las cuentas funcionen al importarlo en otro equipo.

## Regenerar el respaldo

```bash
mysqldump -uroot --default-character-set=utf8mb4 --single-transaction \
  --routines --triggers --no-tablespaces \
  farmacia > database/diagramas/farmacia.sql
```

## Orden de los módulos en el diagrama

1. **Seguridad y acceso:** `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
2. **Catálogo farmacéutico:** `productos`, `categorias`, `laboratorios`, `formas_farmaceuticas`, `presentaciones`, `denominaciones_comunes_internacionales`, `sinonimias`.
3. **Organización:** `sucursales`, `empleados`, `ajustes`.
4. **Sistema:** `migrations`.
