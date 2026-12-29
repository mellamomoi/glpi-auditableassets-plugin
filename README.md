# Activos auditables (Auditable Assets)

Plugin para GLPI 12 que permite clasificar los activos como propiedad auditable de la empresa, no auditable/personal o pendiente de revisión.

**Versión:** 1.0.0

**Repositorio:** [glpi-auditableassets-plugin](https://github.com/mellamomoi/glpi-auditableassets-plugin)

## Clasificación

El plugin guarda la clasificación en su propia tabla, `glpi_plugin_auditableassets_assets`, identificando cada registro por tipo e ID del activo. No agrega columnas a las tablas principales de GLPI.

El campo `is_auditable` admite estos valores:

- `NULL`: el activo aún no se ha revisado o no tiene clasificación.
- `1`: activo auditable perteneciente a la empresa.
- `0`: activo no auditable o personal.

Los consumidores, como Delivery Notes, deben incluir únicamente los activos marcados explícitamente con `1`.

## Uso

- Agrega el selector **Clasificación de auditoría** centrado en el formulario principal de cada activo compatible.
- Mientras no haya una clasificación guardada, muestra una advertencia roja para indicar si el activo pertenece a la empresa.
- La advertencia desaparece después de guardar cualquiera de las dos clasificaciones.
- Los usuarios con permisos de actualización pueden cambiar la clasificación; los demás solo pueden verla.
- Agrega **Calidad de activos** al menú **Activos**. El panel muestra los activos pendientes de clasificación, sin usuario asignado y con datos incompletos. Al seleccionar una tarjeta, la lista se filtra por esa categoría; cada nombre abre la ficha del activo. Para cada tipo de activo revisa los campos disponibles entre nombre, número de serie, fabricante y modelo.

## Instalación

1. Copia la carpeta `auditableassets` al directorio `plugins` de GLPI.
2. En GLPI, abre **Configuración > Complementos**.
3. Instala y activa **Auditable Assets**.

Al desinstalar el plugin se elimina su tabla de clasificaciones y los valores almacenados.
