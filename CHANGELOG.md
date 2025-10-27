# Changelog

All notable changes to the Paragraph Type Manager module will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-10-24

### Added
- Initial release of Paragraph Type Manager module
- **Drupal 10 and Drupal 11 compatibility**
- **Interactive Guide Page** in admin area with comprehensive examples and documentation
- Core service `ParagraphTypeConfigManager` for managing paragraph type configurations
- **Guide page controller** (`/admin/config/development/paragraph-type-manager`) with:
  - Complete feature overview
  - Step-by-step Admin UI instructions with examples
  - Comprehensive Drush command reference
  - Workflow examples (local → dev → production)
  - Configuration details (what gets exported/imported)
  - Troubleshooting guide and best practices
- Export functionality for selective paragraph type export
- Import functionality for selective paragraph type import with overwrite support
- Admin UI forms for export and import operations
- Drush commands for command-line export/import:
  - `paragraph-type:list` - List all paragraph types
  - `paragraph-type:export` - Export selected or all paragraph types
  - `paragraph-type:import` - Import selected or all paragraph types
  - `paragraph-type:available` - Show available imports
- Batch processing support for handling multiple paragraph types
- Option to include host entity reference fields in export
- Automatic cache clearing after import
- Integration with Drupal's configuration sync directory
- Comprehensive error handling and logging
- User-friendly success/error messages
- Full documentation (README, INSTALL guide)

### Features
- Exports all related configuration:
  - Paragraph type definitions
  - Field storage configurations
  - Field instance configurations
  - Entity form displays
  - Entity view displays
  - Host entity reference fields (optional)
- Supports selective export/import or bulk operations
- Works seamlessly with version control workflows
- Validates paragraph types before export/import
- Confirmation prompts for destructive operations

### Security
- Uses Drupal core permissions:
  - `export configuration` for export operations
  - `import configuration` for import operations
- Proper access control on all routes
- Input validation on all forms

### Developer Experience
- Clean service-based architecture
- Dependency injection throughout
- PSR-4 autoloading
- Proper Drupal coding standards
- Comprehensive inline documentation
- Extensible design for custom implementations

## Roadmap

### Planned for Future Releases

#### [1.1.0] - Scheduled Export/Import
- Scheduled export jobs via cron
- Email notifications on export/import completion
- Export history tracking

#### [1.2.0] - Enhanced Filtering
- Filter paragraph types by tags/categories
- Search functionality in selection forms
- Bulk select/deselect options

#### [1.3.0] - Advanced Features
- Dry-run mode for imports
- Dependency validation before import
- Configuration diff viewer
- Rollback functionality

#### [2.0.0] - Multi-site Support
- Export to multiple environments
- Remote import/export via API
- Configuration sync between sites
- Multi-site deployment workflows

## Notes

This module was created to streamline the paragraph type deployment workflow across multiple Drupal environments. It integrates with Drupal's native configuration management system while providing specialized tools for paragraph type configurations.

## Support

For bug reports, feature requests, or contributions, please contact your development team or create an issue in your project repository.

