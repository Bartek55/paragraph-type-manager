<?php

namespace Drupal\paragraph_type_manager\Commands;

use Drupal\paragraph_type_manager\ParagraphTypeConfigManager;
use Drush\Commands\DrushCommands;

/**
 * Drush commands for paragraph type management.
 */
class ParagraphTypeCommands extends DrushCommands {

  /**
   * The paragraph type config manager.
   *
   * @var \Drupal\paragraph_type_manager\ParagraphTypeConfigManager
   */
  protected $configManager;

  /**
   * Constructs a ParagraphTypeCommands object.
   *
   * @param \Drupal\paragraph_type_manager\ParagraphTypeConfigManager $config_manager
   *   The paragraph type config manager.
   */
  public function __construct(ParagraphTypeConfigManager $config_manager) {
    parent::__construct();
    $this->configManager = $config_manager;
  }

  /**
   * List all available paragraph types.
   *
   * @command paragraph-type:list
   * @aliases ptl,pt-list
   * @usage paragraph-type:list
   *   List all available paragraph types.
   */
  public function listParagraphTypes() {
    $types = $this->configManager->getAllParagraphTypes();

    if (empty($types)) {
      $this->logger()->warning('No paragraph types found.');
      return;
    }

    $this->logger()->success(dt('Available paragraph types:'));
    
    $rows = [];
    $rows[] = ['Machine Name', 'Label'];
    foreach ($types as $machine_name => $label) {
      $rows[] = [$machine_name, $label];
    }

    $this->io()->table($rows[0], array_slice($rows, 1));
  }

  /**
   * Export paragraph types to config sync directory.
   *
   * @param string $types
   *   Comma-separated list of paragraph type machine names, or 'all'.
   * @param array $options
   *   Command options.
   *
   * @command paragraph-type:export
   * @aliases pte,pt-export
   * @option include-host-fields Include host entity reference fields in export.
   * @usage paragraph-type:export all
   *   Export all paragraph types.
   * @usage paragraph-type:export hero_banner,text_block
   *   Export specific paragraph types.
   * @usage paragraph-type:export all --include-host-fields
   *   Export all paragraph types including host entity fields.
   */
  public function exportParagraphTypes(
    $types,
    array $options = ['include-host-fields' => FALSE]
  ) {
    $include_host_fields = $options['include-host-fields'];

    // Get list of types to export.
    if (strtolower($types) === 'all') {
      $available_types = $this->configManager->getAllParagraphTypes();
      $types_to_export = array_keys($available_types);
      
      if (empty($types_to_export)) {
        $this->logger()->error('No paragraph types found to export.');
        return;
      }
      
      $this->logger()->notice(dt('Exporting all @count paragraph types...', ['@count' => count($types_to_export)]));
    }
    else {
      $types_to_export = array_map('trim', explode(',', $types));
      
      // Validate that the types exist.
      $available_types = $this->configManager->getAllParagraphTypes();
      foreach ($types_to_export as $type) {
        if (!isset($available_types[$type])) {
          $this->logger()->error(dt('Paragraph type "@type" not found.', ['@type' => $type]));
          return;
        }
      }
    }

    // Perform the export.
    $this->logger()->notice(dt('Exporting paragraph types: @types', [
      '@types' => implode(', ', $types_to_export),
    ]));

    $result = $this->configManager->exportParagraphTypes($types_to_export, $include_host_fields);

    if ($result['success']) {
      $this->logger()->success(dt('Successfully exported @count configuration items to @dir', [
        '@count' => count($result['exported']),
        '@dir' => $result['directory'],
      ]));
      
      if (!empty($result['exported'])) {
        $this->logger()->notice(dt('Exported configurations:'));
        foreach ($result['exported'] as $config_name) {
          $this->logger()->notice('  - ' . $config_name);
        }
      }
      
      // Create download link if on Pantheon.
      if ($result['is_pantheon'] && !empty($result['exported'])) {
        $this->configManager->cleanupOldArchives();
        $download_url = $this->configManager->createDownloadableArchive($result['exported']);
        
        if ($download_url) {
          $this->logger()->success(dt('Download archive created!'));
          $this->logger()->notice(dt('Download URL: @url', ['@url' => $download_url]));
          $this->logger()->notice(dt('Archive will be available for 24 hours.'));
          $this->logger()->warning(dt('Next steps:'));
          $this->logger()->warning(dt('1. Download the archive from the URL above'));
          $this->logger()->warning(dt('2. Extract it locally'));
          $this->logger()->warning(dt('3. Copy files to config/sync directory'));
          $this->logger()->warning(dt('4. Commit to Git: git add config/sync && git commit -m "Export paragraph types"'));
          $this->logger()->warning(dt('5. Push to deploy'));
        }
      }
    }
    else {
      $this->logger()->error('Export failed with errors:');
      foreach ($result['errors'] as $error) {
        $this->logger()->error('  - ' . $error);
      }
    }
  }

  /**
   * Import paragraph types from config sync directory.
   *
   * @param string $types
   *   Comma-separated list of paragraph type machine names, or 'all'.
   * @param array $options
   *   Command options.
   *
   * @command paragraph-type:import
   * @aliases pti,pt-import
   * @option no-overwrite Do not overwrite existing configuration.
   * @usage paragraph-type:import all
   *   Import all available paragraph types from sync directory.
   * @usage paragraph-type:import hero_banner,text_block
   *   Import specific paragraph types.
   * @usage paragraph-type:import all --no-overwrite
   *   Import all types but skip existing configurations.
   */
  public function importParagraphTypes(
    $types,
    array $options = ['no-overwrite' => FALSE]
  ) {
    $overwrite = !$options['no-overwrite'];

    // Get list of types to import.
    if (strtolower($types) === 'all') {
      $available_imports = $this->configManager->getAvailableImports();
      $types_to_import = array_keys($available_imports);
      
      if (empty($types_to_import)) {
        $this->logger()->error('No paragraph types found in sync directory to import.');
        return;
      }
      
      $this->logger()->notice(dt('Importing all @count paragraph types...', ['@count' => count($types_to_import)]));
    }
    else {
      $types_to_import = array_map('trim', explode(',', $types));
      
      // Validate that the types exist in sync.
      $available_imports = $this->configManager->getAvailableImports();
      foreach ($types_to_import as $type) {
        if (!isset($available_imports[$type])) {
          $this->logger()->error(dt('Paragraph type "@type" not found in sync directory.', ['@type' => $type]));
          return;
        }
      }
    }

    // Confirm before proceeding.
    if (!$this->io()->confirm(dt('This will import and potentially overwrite @count paragraph type(s). Continue?', [
      '@count' => count($types_to_import),
    ]))) {
      $this->logger()->warning('Import cancelled.');
      return;
    }

    // Perform the import.
    $this->logger()->notice(dt('Importing paragraph types: @types', [
      '@types' => implode(', ', $types_to_import),
    ]));

    $result = $this->configManager->importParagraphTypes($types_to_import, $overwrite);

    if ($result['success']) {
      $this->logger()->success(dt('Successfully imported @count configuration items.', [
        '@count' => count($result['imported']),
      ]));
      
      if (!empty($result['imported'])) {
        $this->logger()->notice(dt('Imported configurations:'));
        foreach ($result['imported'] as $config_name) {
          $this->logger()->notice('  - ' . $config_name);
        }
      }
      
      // Clear caches.
      $this->logger()->notice('Clearing caches...');
      drupal_flush_all_caches();
      $this->logger()->success('Caches cleared.');
    }
    else {
      $this->logger()->error('Import failed with errors:');
      foreach ($result['errors'] as $error) {
        $this->logger()->error('  - ' . $error);
      }
    }
  }

  /**
   * Show available paragraph types in sync directory.
   *
   * @command paragraph-type:available
   * @aliases pta,pt-available
   * @usage paragraph-type:available
   *   Show paragraph types available for import from sync directory.
   */
  public function availableParagraphTypes() {
    $available = $this->configManager->getAvailableImports();

    if (empty($available)) {
      $this->logger()->warning('No paragraph types found in config sync directory.');
      return;
    }

    $this->logger()->success(dt('Paragraph types available for import:'));
    
    $rows = [];
    $rows[] = ['Machine Name', 'Label'];
    foreach ($available as $machine_name => $label) {
      $rows[] = [$machine_name, $label];
    }

    $this->io()->table($rows[0], array_slice($rows, 1));
  }

}

