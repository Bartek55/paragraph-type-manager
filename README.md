# Paragraph Type Manager

[![Drupal 10](https://img.shields.io/badge/Drupal-10-blue.svg)](https://www.drupal.org/project/drupal)
[![Drupal 11](https://img.shields.io/badge/Drupal-11-blue.svg)](https://www.drupal.org/project/drupal)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)

**Author:** Bartek Trociuk  
**Repository:** [https://github.com/Bartek55/paragraph-type-manager](https://github.com/Bartek55/paragraph-type-manager)

A Drupal 10 & 11 compatible module that provides selective export and import of paragraph types and their related configuration through both an admin UI and Drush commands, with an integrated guide page.

**✅ Pantheon Hosting Compatible** - Automatically detects and adapts to Pantheon's read-only filesystem.  
**🆕 Export from ANY Pantheon environment** - Creates downloadable archives (works on Test/Live too!)

---

## 🎯 Why Use This Module?

**The Problem:** Deploying paragraph types between Drupal environments is tedious. You need to manually export/import multiple configuration files, remember all related field configs, and deal with complex dependencies.

**The Solution:** This module handles everything automatically! Just select your paragraph types and click export or run a single Drush command. All related configs (fields, displays, storage) are included automatically.

**Perfect For:**
- 🚀 **DevOps Teams** - Streamline your deployment pipeline
- 👨‍💻 **Developers** - Save hours on manual config management  
- 🏢 **Agencies** - Deploy client sites faster
- 🌐 **Pantheon Users** - Works seamlessly with Pantheon's architecture

---

## 📋 Table of Contents

- [Why Use This Module?](#-why-use-this-module)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick Start](#-quick-start)
- [Usage](#usage)
  - [Admin UI](#admin-ui)
  - [Drush Commands](#drush-commands)
- [Workflow Examples](#workflow-examples)
- [What Gets Exported/Imported](#what-gets-exportedimported)
- [Pantheon Hosting](#pantheon-hosting)
- [Troubleshooting](#troubleshooting)
- [Best Practices](#best-practices)
- [Development](#development)
- [Contributing](#contributing)
- [Support](#-support)
- [License](#-license)

---

## ✨ Features

- **Pantheon Compatible**: Automatically adapts to Pantheon's read-only filesystem
- **Selective Export/Import**: Choose specific paragraph types or export/import all at once
- **Comprehensive Config Handling**: Automatically includes all related configuration:
  - Paragraph type definitions
  - Field storage and field instances
  - Entity form displays
  - Entity view displays
  - Optional: Host entity reference fields
- **Multiple Interfaces**: Both admin UI and Drush commands available
- **Batch Processing**: Efficient handling of multiple paragraph types
- **Overwrite Support**: Import with automatic overwriting of existing configurations
- **Config Sync Integration**: Works seamlessly with Drupal's configuration sync system

## Requirements

- Drupal 10.x or 11.x
- Paragraphs module (^1.16 or higher)
- Drush (^11, ^12, or ^13)
- Works on any hosting (Local, Pantheon, Acquia, Platform.sh, etc.)

## Installation

### Method 1: Manual Installation

1. Download or clone this repository
2. Place the module in `web/modules/custom/paragraph_type_manager`
3. Enable the module:
   ```bash
   drush en paragraph_type_manager -y
   ```

### Method 2: Composer (if published)

```bash
composer require drupal/paragraph_type_manager
drush en paragraph_type_manager -y
```

**For Pantheon Users:** See [PANTHEON.md](PANTHEON.md) for Pantheon-specific workflows and tips.

**🎉 NEW:** Export now works on **ALL Pantheon environments** (including Test/Live)! The module creates downloadable `.tar.gz` archives accessible via public URL. No SFTP needed!

---

## 🚀 Quick Start

### Export from Local/Dev
```bash
# 1. List your paragraph types
drush paragraph-type:list

# 2. Export all paragraph types
drush paragraph-type:export all

# 3. Commit to Git
git add config/sync
git commit -m "Add paragraph types"
git push
```

### Import on Staging/Production
```bash
# 1. Pull latest code
git pull

# 2. Check what's available
drush paragraph-type:available

# 3. Import all
drush paragraph-type:import all
```

**That's it!** Your paragraph types are now deployed. 🎉

### Using the Admin UI

1. Navigate to **Configuration → Development → Paragraph Type Manager**
2. Click the **"Export Paragraph Types"** tab
3. Select your paragraph types and click **"Export Selected Types"**
4. Commit the generated files in `config/sync` to Git
5. On your target environment, go to the **"Import Paragraph Types"** tab
6. Select the types to import and confirm

---

## Usage

### Admin UI

Navigate to **Configuration → Development → Paragraph Type Manager**

#### Guide Page (Recommended Starting Point)

1. Go to **Configuration → Development → Paragraph Type Manager**
2. You'll see a comprehensive guide page with:
   - Overview of features
   - Detailed Admin UI usage instructions with examples
   - Complete Drush commands reference
   - Workflow examples for local → production deployment
   - What gets exported/imported
   - Troubleshooting tips and best practices
3. Use the quick action links to navigate to Export or Import pages

#### Export Paragraph Types

1. Go to **Configuration → Development → Export Paragraph Types**
2. Select the paragraph types you want to export
3. Optionally check "Include host entity reference fields" to export fields on nodes/other entities that reference these paragraph types
4. Click "Export Selected Types"
5. Configurations are exported to your config sync directory

#### Import Paragraph Types

1. Go to **Configuration → Development → Import Paragraph Types**
2. The form shows all paragraph types available in the sync directory
3. Select the paragraph types you want to import
4. Review the warning about overwriting existing configurations
5. Click "Import Selected Types"
6. Confirm the import
7. Caches are automatically cleared after import

### Drush Commands

#### List Available Paragraph Types

```bash
# List all paragraph types in the active database
drush paragraph-type:list
drush ptl  # Alias
```

#### Export Paragraph Types

```bash
# Export all paragraph types
drush paragraph-type:export all

# Export specific paragraph types
drush paragraph-type:export hero_banner,text_block,testimonial

# Export with host entity reference fields
drush paragraph-type:export all --include-host-fields

# Aliases
drush pte all
drush pt-export all
```

#### Import Paragraph Types

```bash
# Import all paragraph types from sync directory
drush paragraph-type:import all

# Import specific paragraph types
drush paragraph-type:import hero_banner,text_block

# Import without overwriting existing configs
drush paragraph-type:import all --no-overwrite

# Aliases
drush pti all
drush pt-import all
```

#### Show Available Imports

```bash
# Show paragraph types available in sync directory
drush paragraph-type:available
drush pta  # Alias
```

## Workflow Examples

### Local Development to Production Workflow

1. **Local Development**:
   ```bash
   # Create paragraph types through Drupal UI
   # Export them to config sync
   drush paragraph-type:export all --include-host-fields
   
   # Commit the config files
   git add config/sync
   git commit -m "Add new paragraph types"
   git push
   ```

2. **Deploy to Dev/Staging**:
   ```bash
   # Pull latest code
   git pull
   
   # Import the new paragraph types
   drush paragraph-type:import all
   ```

3. **Deploy to Production**:
   ```bash
   # Pull latest code
   git pull
   
   # Review what's available
   drush paragraph-type:available
   
   # Import specific types (or all)
   drush paragraph-type:import all
   ```

### Selective Import Example

If you only want to import specific paragraph types:

```bash
# See what's available
drush paragraph-type:available

# Import only the ones you need
drush paragraph-type:import hero_banner,call_to_action
```

## What Gets Exported/Imported

For each selected paragraph type, the module handles:

1. **Paragraph Type Entity**: `paragraphs.paragraphs_type.{TYPE}`
2. **Field Storage**: `field.storage.paragraph.{FIELD}`
3. **Field Instances**: `field.field.paragraph.{TYPE}.{FIELD}`
4. **Form Displays**: `core.entity_form_display.paragraph.{TYPE}.{MODE}`
5. **View Displays**: `core.entity_view_display.paragraph.{TYPE}.{MODE}`
6. **Host Entity Fields** (optional): `field.field.node.*.{PARAGRAPH_FIELD}`

## Permissions

The module uses Drupal core configuration permissions:

- **Export configuration**: Required to access the export form and use export commands
- **Import configuration**: Required to access the import form and use import commands

## Troubleshooting

### No paragraph types showing in export form

- Ensure the Paragraphs module is enabled
- Verify you have created paragraph types through the Drupal UI

### No paragraph types showing in import form

- Ensure you have exported paragraph types to the config sync directory
- Check that your `$settings['config_sync_directory']` is correctly configured in `settings.php`
- Verify the sync directory contains `paragraphs.paragraphs_type.*.yml` files

### "Failed to create config directory" error

- **On Pantheon:** This is expected! The module automatically uses `sites/default/files/config-export` instead
- Check the success message to see where files were actually exported
- See [PANTHEON.md](PANTHEON.md) for complete Pantheon workflow

### Import fails with dependency errors

- Ensure all required modules are enabled on the target environment
- Import paragraph types before importing content that uses them
- Check that all field types used in the paragraph types are available

### Permissions issues

- Ensure your user account has "export configuration" and "import configuration" permissions
- These are typically restricted to administrators

## Best Practices

1. **Always use version control**: Commit exported config files to Git
2. **Test imports on staging**: Never import directly to production without testing
3. **Use batch operations**: For many paragraph types, the module automatically uses batch processing
4. **Include host fields when needed**: Use `--include-host-fields` if you're moving paragraph types to a new site
5. **Clear caches after import**: The module does this automatically, but manual clears may be needed in some cases
6. **Review before importing**: Always check what's available with `drush paragraph-type:available` before importing

## Development

### Module Structure

```
paragraph_type_manager/
├── src/
│   ├── Commands/
│   │   └── ParagraphTypeCommands.php
│   ├── Form/
│   │   ├── ParagraphTypeExportForm.php
│   │   └── ParagraphTypeImportForm.php
│   └── ParagraphTypeConfigManager.php
├── paragraph_type_manager.info.yml
├── paragraph_type_manager.services.yml
├── paragraph_type_manager.routing.yml
├── paragraph_type_manager.links.menu.yml
└── README.md
```

### Extending the Module

The core service `ParagraphTypeConfigManager` can be used in custom code:

```php
// Get the service
$manager = \Drupal::service('paragraph_type_manager.config_manager');

// Get all paragraph types
$types = $manager->getAllParagraphTypes();

// Get related config for a specific type
$configs = $manager->getRelatedConfig('hero_banner', TRUE);

// Export paragraph types
$result = $manager->exportParagraphTypes(['hero_banner'], TRUE);

// Import paragraph types
$result = $manager->importParagraphTypes(['hero_banner'], TRUE);
```

## Pantheon Hosting

This module is fully compatible with Pantheon hosting. **🎉 NEW:** Export now works on **ALL environments** including Test and Live!

### How It Works
When you export on Pantheon (any environment), the module:
1. Saves configs to `sites/default/files/config-export/`
2. Creates a downloadable `.tar.gz` archive at `sites/default/files/config-archives/`
3. Provides a public download URL (no SFTP needed!)
4. Automatically cleans up archives older than 24 hours

### Pantheon Documentation
- **[PANTHEON_QUICKREF.md](PANTHEON_QUICKREF.md)** - Quick reference with download examples (⚡ Start here!)
- **[PANTHEON.md](PANTHEON.md)** - Complete guide with:
  - How downloadable archives work
  - Export from Test/Live instructions
  - Recommended workflows (Local → Pantheon)
  - Directory locations
  - Troubleshooting Pantheon-specific issues
  - Environment capabilities table

## Contributing

Contributions are welcome! Here's how you can help:

### Reporting Issues

1. Check if the issue already exists in the [Issues](https://github.com/Bartek55/paragraph-type-manager/issues) section
2. Create a new issue with:
   - Clear description of the problem
   - Steps to reproduce
   - Expected vs actual behavior
   - Drupal version and environment details

### Submitting Pull Requests

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/my-new-feature`
3. Make your changes following Drupal coding standards
4. Test thoroughly on both Drupal 10 and 11
5. Commit your changes: `git commit -am 'Add some feature'`
6. Push to the branch: `git push origin feature/my-new-feature`
7. Submit a pull request

### Development Guidelines

- Follow [Drupal Coding Standards](https://www.drupal.org/docs/develop/standards)
- Add comments for complex logic
- Update documentation as needed
- Test on multiple environments (local, Pantheon, etc.)

---

## 📞 Support

- **Issues:** [GitHub Issues](https://github.com/Bartek55/paragraph-type-manager/issues)
- **Discussions:** [GitHub Discussions](https://github.com/Bartek55/paragraph-type-manager/discussions)
- **Author:** Bartek Trociuk

---

## 📄 License

This module is licensed under the GNU General Public License v3.0 - see the [LICENSE](LICENSE) file for details.

**GPL-3.0-or-later** - You are free to use, modify, and distribute this module under the terms of the GPL-3.0 license.

---

## ⭐ Star this Repository

If you find this module helpful, please give it a star on GitHub! It helps others discover the project.

---

**Made with ❤️ by Bartek Trociuk**

