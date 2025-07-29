# Cobertura de requisitos del pliego – Módulo de Almacenamiento Físico

Este documento relaciona cada requisito funcional del pliego de prescripciones técnicas de la Diputación de Pontevedra con la solución aportada en el plugin **sfPhysicalStoragePlugin**.  Las referencias entre corchetes corresponden a las líneas relevantes de los documentos originales.

## Campos obligatorios del registro

| Requisito | Implementación |
|---|---|
| Captura de **título**, tipologías de almacenamiento **móvil** y **estático**, estado de conservación física, institución propietaria/custodia, ubicación y fechas relevantes【989512024530743†L615-L633】 | El modelo `PhysicalStorage` define campos como `title`, `mobile_storage_type`, `static_storage_type`, `physical_preservation_status`, `owner_institution_id` y `location`, además de las referencias jerárquicas (`book_reference`, `box_reference`, `shelf_reference`, etc.)【275695804585436†L69-L107】.  El formulario `PhysicalStorageForm` expone estos campos para su edición. |
| Flexibilidad para ampliar campos tras validación por la Diputación【989512024530743†L620-L623】 | La estructura se basa en Doctrine; nuevos campos o tablas pueden añadirse fácilmente modificando `config/doctrine/schema.yml` y regenerando modelos. |

## Búsquedas y filtros

El pliego exige búsquedas por distintos niveles jerárquicos (unidad de instalación, número de expediente) y estados de conservación【989512024530743†L633-L644】.

- **Filtro por campos básicos**: `PhysicalStorageFilterForm` permite filtrar por título, tipo de almacenamiento, estado de conservación física y ubicación.  En el listado (`executeIndex`) se aplica la consulta filtrada.
- **Búsqueda libre**: `PhysicalStorageSearchForm` admite una cadena de texto; `executeSearch` busca coincidencias en los campos `title` y `location`.  Puede ampliarse para incluir referencias jerárquicas y ElasticSearch.
- **Rutas dedicadas**: las rutas declaradas en `config/routing.yml` (`physicalStorage/search`) proporcionan puntos de entrada REST‑like para las búsquedas.

## Informes

El pliego solicita al menos tres informes: listado de almacenamientos, informes estadísticos y desgloses【989512024530743†L655-L663】.

- **Listado**: la acción `executeIndex` y su plantilla muestran un listado con paginación básica.  Se puede exportar a CSV/PDF añadiendo lógica en el controlador.
- **Informe estadístico**: `PhysicalStorageTable::generateReport()` devuelve agrupaciones simples (por ejemplo, número de entradas por título) y la vista `reportSuccess.php` las presenta.  La tarea CLI `physical-storage:report` produce un informe por consola y sirve de base para añadir exportación.
- **Desglose**: futuros desarrollos pueden generar informes por estado de conservación, por institución o por nivel jerárquico.  El modelo y la estructura son lo suficientemente flexibles para soportar estos cálculos.

## Compatibilidad e integración

| Requisito | Implementación |
|---|---|
| Total compatibilidad con la versión de AtoM en producción y sus evoluciones【989512024530743†L615-L633】 | El plugin está construido sobre Symfony 1.4 y Doctrine, como AtoM 2.x.  No modifica el núcleo; se instala y se puede activar o desactivar sin afectar a otros módulos. |
| Plan de pruebas y entorno aislado【849578043589570†L71-L116】 | La estructura sugiere desplegar el plugin en un entorno de desarrollo basado en *docker-compose* según la estrategia de desarrollo seguro【849578043589570†L8-L26】.  Se recomienda añadir pruebas unitarias y funcionales en `plugins/sfPhysicalStoragePlugin/test`. |
| Cesión de código y documentación【989512024530743†L728-L745】 | El código se entrega en este repositorio bajo el espacio de nombres `sfPhysicalStoragePlugin`.  La documentación (este archivo y `README.md`) explica la solución y su instalación. |

## Tareas iniciales ejecutables

- **Instalación**: el comando `php symfony physical-storage:install` ejecuta las tareas de Doctrine para crear la estructura de base de datos.  También se documenta en el `README.md`.
- **Informe por CLI**: `php symfony physical-storage:report` consulta la base de datos y muestra un recuento de registros, cumpliendo con la petición de informes【989512024530743†L655-L663】.
- **CRUD y administración**: los módulos `physicalStorage` y `physicalStorageAdmin` ofrecen interfaces básicas para crear, consultar, modificar y eliminar registros tanto a nivel público como administrativo.  Estos módulos se pueden ampliar con funcionalidades de control de acceso (credenciales) y validaciones adicionales.

## Consideraciones para futuras iteraciones

El desarrollo descrito constituye una primera fase basada en la información aportada.  Según avance el proyecto y la Diputación confirme versiones, plugins instalados y personalizaciones de AtoM【485136955535199†L70-L99】, deberán ajustarse los modelos, formularios y rutas.  Además, se recomienda:

- Integrar el plugin con el sistema de búsqueda de ElasticSearch ya presente en AtoM para mejorar el rendimiento y las capacidades de filtrado.
- Añadir autenticación y control de permisos (usuarios roles) a las acciones administrativas.
- Extender la generación de informes con gráficos y exportación a formatos de oficina, así como la integración con el motor de informes de la Diputación.