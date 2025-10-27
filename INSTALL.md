# Installation Guide

## Prerequisites

Ensure you have:
- Drupal 10.x installed
- Paragraphs module installed (`drupal/paragraphs`)
- Drush installed (`drush/drush`)
- Configuration sync directory configured in `settings.php`

## Configuration Sync Directory Setup

Before using this module, ensure your configuration sync directory is properly configured. In your `web/sites/default/settings.php`, add or verify:

```php
/**
 * Location of the site configuration files.
 */
$settings['config_sync_directory'] = '../config/sync';
```

Create the directory if it doesn't exist:

```bash
mkdir -p config/sync
```

## Installation Steps

### 1. Enable the Module

Using Drush (recommended):

```bash
drush en paragraph_type_manager -y
drush cr
```

Or via Drupal UI:
1. Navigate to **Extend** (`/admin/modules`)
2. Find "Paragraph Type Manager" in the Configuration section
3. Check the box next to it
4. Click "Install"
5. Clear caches

### 2. Verify Installation

Check that the module is enabled:

```bash
drush pml | grep paragraph_type_manager
```

Verify Drush commands are available:

```bash
drush paragraph-type:list
```

Verify admin pages are accessible:
- Navigate to **Configuration** → **Development** → **Export Paragraph Types**
- Navigate to **Configuration** → **Development** → **Import Paragraph Types**

## Quick Start

### Export Paragraph Types (Local Development)

1. Create paragraph types through Drupal UI at `/admin/structure/paragraphs_type`
2. Export them to config sync:

```bash
drush paragraph-type:export all
```

3. Verify the exports:

```bash
ls -la config/sync/paragraphs.paragraphs_type.*
```

4. Commit to version control:

```bash
git add config/sync
git commit -m "Export paragraph types"
git push
```

### Import Paragraph Types (Dev/Staging/Production)

1. Pull the latest code:

```bash
git pull
```

2. Check what's available to import:

```bash
drush paragraph-type:available
```

3. Import the paragraph types:

```bash
drush paragraph-type:import all
```

## Troubleshooting Installation

### Module won't enable

**Issue**: "The following module is missing: paragraphs"

**Solution**: Install the Paragraphs module first:

```bash
composer require drupal/paragraphs
drush en paragraphs -y
drush en paragraph_type_manager -y
```

### Drush commands not found

**Issue**: `drush paragraph-type:list` shows "Command not found"

**Solution**: Clear Drush cache:

```bash
drush cr
drush cc drush
```

### Permission denied errors

**Issue**: Cannot access export/import forms

**Solution**: Grant proper permissions to your user role:
1. Go to **People** → **Permissions** (`/admin/people/permissions`)
2. Find "Export configuration" and "Import configuration"
3. Grant these permissions to appropriate roles
4. Clear cache

### Config sync directory not found

**Issue**: "The config sync directory is not defined in settings.php"

**Solution**: Add to `settings.php`:

```php
$settings['config_sync_directory'] = '../config/sync';
```

Then create the directory:

```bash
mkdir -p config/sync
chmod 755 config/sync
```

## Next Steps

After installation:

1. Read the [README.md](README.md) for detailed usage instructions
2. Create your first paragraph types
3. Export them using the module
4. Test import on a development environment
5. Integrate into your deployment workflow

## Uninstallation

To remove the module:

```bash
drush pmu paragraph_type_manager -y
drush cr
```

Note: Uninstalling this module will NOT remove your paragraph types or their configurations. It only removes the export/import functionality.

