# sfPhysicalStoragePlugin

This plugin provides a standalone **Physical Storage** module for [AtoM](https://www.accesstomemory.org) based on Symfony 1.4 and Doctrine.  It aims to satisfy the functional requirements set out in the Diputación de Pontevedra tender documents for the *Módulo de Almacenamiento Físico*.  The plugin encapsulates its own database schema, forms, routes, controllers and CLI tasks so it can be enabled or disabled independently of the core application.

## Features

* **Custom Doctrine schema**: defines a `PhysicalStorage` model and related tables to capture hierarchical references (libro/caja/estantería), title, preservation state, storage type, owner institution and dates【275695804585436†L69-L107】.
* **REST‑like routing**: configurable routes for listing, viewing, creating, updating, deleting, searching and reporting on physical storage records.
* **Admin and public modules**: the `physicalStorage` module offers public CRUD operations, while `physicalStorageAdmin` adds a separate namespace for administrative tasks.
* **Filter and search forms**: users can filter by title, type, preservation status and location, or perform a free‑text search across title and location.
* **Report generation**: simple reporting functionality via web and command‑line tasks, ready to be extended for full statistical reports as required in the pliego【989512024530743†L655-L663】.
* **Translation support**: sample Spanish translations included via XLIFF.

## Installation

1. Copy or check out the plugin into your project under `plugins/sfPhysicalStoragePlugin`.
2. Enable the plugin in your application configuration (`config/ProjectConfiguration.class.php`):

   ```php
   $this->enablePlugins('sfPhysicalStoragePlugin');
   ```

3. Build the database schema and models:

   ```bash
   php symfony doctrine:build --all --and-load
   php symfony physical-storage:install
   ```

4. Clear the cache and test the module:

   ```bash
   php symfony cc
   php symfony run
   ```

5. Access the module via `/physical-storage` (public) or `/physical-storage-admin` (admin) depending on your routing configuration.

## Directory Structure

The plugin follows the standard Symfony 1.x plugin layout:

```
sfPhysicalStoragePlugin/
├── config/
│   ├── doctrine/schema.yml     Doctrine schema definitions
│   ├── routing.yml             Route configuration for the module
│   └── sfPhysicalStoragePluginConfiguration.class.php  Plugin bootstrap
├── i18n/                       Translation files (XLIFF/YAML)
├── lib/
│   ├── model/                  Doctrine models and tables
│   ├── form/                   Symfony forms for data entry and filtering
│   └── task/                   CLI tasks for installation and reporting
├── modules/
│   ├── physicalStorage/        Public module (CRUD + search + report)
│   └── physicalStorageAdmin/   Administrative module
└── README.md                   This document
```

## Extending the Plugin

The current implementation provides the scaffolding and minimal functionality needed to satisfy the tender requirements.  Developers are encouraged to extend the following areas:

* **Customise forms**: add or remove fields in `PhysicalStorageForm` to reflect the final set of attributes defined by the Diputación【989512024530743†L615-L633】.
* **Enhance searching**: integrate ElasticSearch to perform full‑text searches across multiple fields and hierarchy levels【989512024530743†L633-L644】.
* **Implement reports**: expand `PhysicalStorageTable::generateReport()` and the `physicalStorage:report` task to output CSV/PDF reports and complex statistics【989512024530743†L655-L663】.
* **Add tests**: place unit and functional tests under `plugins/sfPhysicalStoragePlugin/test` to ensure stable operation.

For more details on the requirements and design considerations, refer to `docs/requirements_coverage.md`.