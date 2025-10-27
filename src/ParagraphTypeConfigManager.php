<?php

namespace Drupal\paragraph_type_manager;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigManagerInterface;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Config\StorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Service for managing paragraph type configuration export/import.
 */
class ParagraphTypeConfigManager {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The active config storage.
   *
   * @var \Drupal\Core\Config\StorageInterface
   */
  protected $activeStorage;

  /**
   * The sync config storage.
   *
   * @var \Drupal\Core\Config\StorageInterface
   */
  protected $syncStorage;

  /**
   * The config manager.
   *
   * @var \Drupal\Core\Config\ConfigManagerInterface
   */
  protected $configManager;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * The logger.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Alternative export storage for Pantheon.
   *
   * @var \Drupal\Core\Config\FileStorage|null
   */
  protected $alternativeStorage;

  /**
   * Constructs a ParagraphTypeConfigManager object.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
    ConfigFactoryInterface $config_factory,
    StorageInterface $active_storage,
    StorageInterface $sync_storage,
    ConfigManagerInterface $config_manager,
    FileSystemInterface $file_system,
    LoggerChannelFactoryInterface $logger_factory
  ) {
    $this->entityTypeManager = $entity_type_manager;
    $this->configFactory = $config_factory;
    $this->activeStorage = $active_storage;
    $this->syncStorage = $sync_storage;
    $this->configManager = $config_manager;
    $this->fileSystem = $file_system;
    $this->logger = $logger_factory->get('paragraph_type_manager');
    
    // Initialize alternative storage for Pantheon.
    $this->initializeAlternativeStorage();
  }

  /**
   * Initialize alternative storage for Pantheon environments.
   */
  protected function initializeAlternativeStorage() {
    // Check if we're on Pantheon or sync directory is not writable.
    if ($this->isPantheon() || !$this->isSyncDirectoryWritable()) {
      $export_dir = 'public://config-export';
      $this->fileSystem->prepareDirectory($export_dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
      $real_path = $this->fileSystem->realpath($export_dir);
      $this->alternativeStorage = new FileStorage($real_path);
    }
  }

  /**
   * Check if running on Pantheon.
   *
   * @return bool
   *   TRUE if on Pantheon, FALSE otherwise.
   */
  protected function isPantheon(): bool {
    return isset($_ENV['PANTHEON_ENVIRONMENT']) || getenv('PANTHEON_ENVIRONMENT') !== FALSE;
  }

  /**
   * Check if sync directory is writable.
   *
   * @return bool
   *   TRUE if writable, FALSE otherwise.
   */
  protected function isSyncDirectoryWritable(): bool {
    try {
      $test_config = 'test_write_' . time();
      $this->syncStorage->write($test_config, ['test' => TRUE]);
      $this->syncStorage->delete($test_config);
      return TRUE;
    }
    catch (\Exception $e) {
      return FALSE;
    }
  }

  /**
   * Get the appropriate storage for export.
   *
   * @return \Drupal\Core\Config\StorageInterface
   *   The storage to use for export.
   */
  protected function getExportStorage(): StorageInterface {
    return $this->alternativeStorage ?? $this->syncStorage;
  }

  /**
   * Get export directory path for display.
   *
   * @return string
   *   The directory path.
   */
  public function getExportDirectory(): string {
    if ($this->alternativeStorage) {
      return 'sites/default/files/config-export';
    }
    return 'config/sync';
  }

  /**
   * Check if using alternative storage.
   *
   * @return bool
   *   TRUE if using alternative storage (Pantheon mode).
   */
  public function isUsingAlternativeStorage(): bool {
    return $this->alternativeStorage !== NULL;
  }

  /**
   * Get all available paragraph types.
   *
   * @return array
   *   Array of paragraph types keyed by machine name.
   */
  public function getAllParagraphTypes(): array {
    try {
      $paragraph_types = $this->entityTypeManager
        ->getStorage('paragraphs_type')
        ->loadMultiple();

      $types = [];
      foreach ($paragraph_types as $type) {
        $types[$type->id()] = $type->label();
      }
      return $types;
    }
    catch (\Exception $e) {
      $this->logger->error('Error loading paragraph types: @message', ['@message' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Get all related configuration for a paragraph type.
   *
   * @param string $paragraph_type
   *   The paragraph type machine name.
   * @param bool $include_host_fields
   *   Whether to include host entity reference fields.
   *
   * @return array
   *   Array of config names.
   */
  public function getRelatedConfig(string $paragraph_type, bool $include_host_fields = FALSE): array {
    $config_names = [];

    // 1. Paragraph type entity itself.
    $config_names[] = "paragraphs.paragraphs_type.$paragraph_type";

    // 2. Field storage and field instances on the paragraph.
    $field_configs = $this->entityTypeManager
      ->getStorage('field_config')
      ->loadByProperties(['entity_type' => 'paragraph', 'bundle' => $paragraph_type]);

    /** @var \Drupal\field\Entity\FieldConfig $field_config */
    foreach ($field_configs as $field_config) {
      $field_name = $field_config->getName();
      
      // Field instance.
      $config_names[] = "field.field.paragraph.$paragraph_type.$field_name";
      
      // Field storage.
      $storage_config_name = "field.storage.paragraph.$field_name";
      if (!in_array($storage_config_name, $config_names)) {
        $config_names[] = $storage_config_name;
      }
    }

    // 3. Entity form displays.
    $form_displays = $this->entityTypeManager
      ->getStorage('entity_form_display')
      ->loadByProperties(['targetEntityType' => 'paragraph', 'bundle' => $paragraph_type]);

    foreach ($form_displays as $display) {
      $config_names[] = $display->getConfigDependencyName();
    }

    // 4. Entity view displays.
    $view_displays = $this->entityTypeManager
      ->getStorage('entity_view_display')
      ->loadByProperties(['targetEntityType' => 'paragraph', 'bundle' => $paragraph_type]);

    foreach ($view_displays as $display) {
      $config_names[] = $display->getConfigDependencyName();
    }

    // 5. Host entity reference fields (optional).
    if ($include_host_fields) {
      $config_names = array_merge($config_names, $this->getHostEntityFields($paragraph_type));
    }

    return array_unique($config_names);
  }

  /**
   * Get host entity fields that reference a paragraph type.
   *
   * @param string $paragraph_type
   *   The paragraph type machine name.
   *
   * @return array
   *   Array of config names for host entity fields.
   */
  protected function getHostEntityFields(string $paragraph_type): array {
    $config_names = [];

    // Find all entity reference revision fields that might reference this paragraph type.
    $field_configs = $this->entityTypeManager
      ->getStorage('field_config')
      ->loadByProperties(['field_type' => 'entity_reference_revisions']);

    /** @var \Drupal\field\Entity\FieldConfig $field_config */
    foreach ($field_configs as $field_config) {
      $settings = $field_config->getSettings();
      
      // Check if this field references paragraph entities.
      if (isset($settings['target_type']) && $settings['target_type'] === 'paragraph') {
        // Check if the handler settings allow this paragraph type.
        $handler_settings = $settings['handler_settings'] ?? [];
        $target_bundles = $handler_settings['target_bundles'] ?? NULL;
        
        // If target_bundles is NULL, all types are allowed.
        // If it's an array, check if our type is in it.
        if ($target_bundles === NULL || in_array($paragraph_type, $target_bundles)) {
          $config_names[] = $field_config->getConfigDependencyName();
          
          // Also include the field storage.
          $storage_config_name = 'field.storage.' . $field_config->getTargetEntityTypeId() . '.' . $field_config->getName();
          if (!in_array($storage_config_name, $config_names)) {
            $config_names[] = $storage_config_name;
          }
        }
      }
    }

    return $config_names;
  }

  /**
   * Export paragraph types to config sync directory.
   *
   * @param array $paragraph_types
   *   Array of paragraph type machine names to export.
   * @param bool $include_host_fields
   *   Whether to include host entity reference fields.
   *
   * @return array
   *   Result array with 'success' (bool) and 'exported' (array of config names).
   */
  public function exportParagraphTypes(array $paragraph_types, bool $include_host_fields = FALSE): array {
    $exported = [];
    $errors = [];
    $storage = $this->getExportStorage();

    foreach ($paragraph_types as $type) {
      try {
        $config_names = $this->getRelatedConfig($type, $include_host_fields);
        
        foreach ($config_names as $config_name) {
          // Load config from active storage.
          $config_data = $this->activeStorage->read($config_name);
          
          if ($config_data !== FALSE) {
            // Write to appropriate storage.
            $storage->write($config_name, $config_data);
            $exported[] = $config_name;
            $this->logger->info('Exported config: @config to @dir', [
              '@config' => $config_name,
              '@dir' => $this->getExportDirectory(),
            ]);
          }
          else {
            $this->logger->warning('Config not found in active storage: @config', ['@config' => $config_name]);
          }
        }
      }
      catch (\Exception $e) {
        $errors[] = "Error exporting $type: " . $e->getMessage();
        $this->logger->error('Error exporting paragraph type @type: @message', [
          '@type' => $type,
          '@message' => $e->getMessage(),
        ]);
      }
    }

    return [
      'success' => empty($errors),
      'exported' => array_unique($exported),
      'errors' => $errors,
      'directory' => $this->getExportDirectory(),
      'is_pantheon' => $this->isUsingAlternativeStorage(),
    ];
  }

  /**
   * Import paragraph types from config sync directory.
   *
   * @param array $paragraph_types
   *   Array of paragraph type machine names to import.
   * @param bool $overwrite
   *   Whether to overwrite existing configuration.
   * @param bool $from_alternative
   *   Whether to import from alternative storage.
   *
   * @return array
   *   Result array with 'success' (bool) and 'imported' (array of config names).
   */
  public function importParagraphTypes(array $paragraph_types, bool $overwrite = TRUE, bool $from_alternative = FALSE): array {
    $imported = [];
    $errors = [];
    
    // Allow importing from alternative storage if specified.
    $import_storage = ($from_alternative && $this->alternativeStorage) 
      ? $this->alternativeStorage 
      : $this->syncStorage;

    foreach ($paragraph_types as $type) {
      try {
        $config_names = $this->getRelatedConfigFromStorage($type, $import_storage);
        
        foreach ($config_names as $config_name) {
          // Read from import storage.
          $config_data = $import_storage->read($config_name);
          
          if ($config_data !== FALSE) {
            // Check if config exists in active storage.
            $exists = $this->activeStorage->exists($config_name);
            
            if (!$exists || $overwrite) {
              // Write to active storage.
              $this->activeStorage->write($config_name, $config_data);
              $imported[] = $config_name;
              $this->logger->info('Imported config: @config', ['@config' => $config_name]);
            }
            else {
              $this->logger->warning('Skipped existing config (overwrite disabled): @config', ['@config' => $config_name]);
            }
          }
          else {
            $this->logger->warning('Config not found in import storage: @config', ['@config' => $config_name]);
          }
        }
      }
      catch (\Exception $e) {
        $errors[] = "Error importing $type: " . $e->getMessage();
        $this->logger->error('Error importing paragraph type @type: @message', [
          '@type' => $type,
          '@message' => $e->getMessage(),
        ]);
      }
    }

    return [
      'success' => empty($errors),
      'imported' => array_unique($imported),
      'errors' => $errors,
    ];
  }

  /**
   * Get related config for a paragraph type from sync storage.
   *
   * @param string $paragraph_type
   *   The paragraph type machine name.
   *
   * @return array
   *   Array of config names found in sync storage.
   */
  protected function getRelatedConfigFromSync(string $paragraph_type): array {
    return $this->getRelatedConfigFromStorage($paragraph_type, $this->syncStorage);
  }

  /**
   * Get related config for a paragraph type from specific storage.
   *
   * @param string $paragraph_type
   *   The paragraph type machine name.
   * @param \Drupal\Core\Config\StorageInterface $storage
   *   The storage to search.
   *
   * @return array
   *   Array of config names found in storage.
   */
  protected function getRelatedConfigFromStorage(string $paragraph_type, StorageInterface $storage): array {
    $config_names = [];
    $all_configs = $storage->listAll();

    // Paragraph type itself.
    $type_config = "paragraphs.paragraphs_type.$paragraph_type";
    if (in_array($type_config, $all_configs)) {
      $config_names[] = $type_config;
    }

    // Fields on paragraph.
    foreach ($all_configs as $config_name) {
      if (strpos($config_name, "field.field.paragraph.$paragraph_type.") === 0 ||
          strpos($config_name, "field.storage.paragraph.") === 0 ||
          strpos($config_name, "core.entity_form_display.paragraph.$paragraph_type.") === 0 ||
          strpos($config_name, "core.entity_view_display.paragraph.$paragraph_type.") === 0) {
        $config_names[] = $config_name;
      }
    }

    return array_unique($config_names);
  }

  /**
   * Get available paragraph types from sync storage.
   *
   * @return array
   *   Array of paragraph types found in sync storage.
   */
  public function getAvailableImports(): array {
    $available = [];
    $all_sync_configs = $this->syncStorage->listAll('paragraphs.paragraphs_type');

    foreach ($all_sync_configs as $config_name) {
      // Extract paragraph type machine name.
      $type_id = str_replace('paragraphs.paragraphs_type.', '', $config_name);
      
      // Read the config to get the label.
      $config_data = $this->syncStorage->read($config_name);
      $label = $config_data['label'] ?? $type_id;
      
      $available[$type_id] = $label;
    }

    return $available;
  }

  /**
   * Get available paragraph types from alternative storage.
   *
   * @return array
   *   Array of paragraph types found in alternative storage.
   */
  public function getAvailableImportsFromAlternative(): array {
    if (!$this->alternativeStorage) {
      return [];
    }

    $available = [];
    $all_configs = $this->alternativeStorage->listAll('paragraphs.paragraphs_type');

    foreach ($all_configs as $config_name) {
      $type_id = str_replace('paragraphs.paragraphs_type.', '', $config_name);
      $config_data = $this->alternativeStorage->read($config_name);
      $label = $config_data['label'] ?? $type_id;
      $available[$type_id] = $label;
    }

    return $available;
  }

  /**
   * Create a downloadable archive of exported configs.
   *
   * @param array $config_names
   *   Array of config names that were exported.
   *
   * @return string|false
   *   The public URL of the archive, or FALSE on failure.
   */
  public function createDownloadableArchive(array $config_names) {
    if (empty($config_names) || !$this->alternativeStorage) {
      return FALSE;
    }

    try {
      // Create archive directory.
      $archive_dir = 'public://config-archives';
      $this->fileSystem->prepareDirectory($archive_dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
      
      // Generate unique filename.
      $timestamp = date('Y-m-d_H-i-s');
      $archive_name = "paragraph-types-export-{$timestamp}.tar.gz";
      $archive_path = $archive_dir . '/' . $archive_name;
      
      // Get real path for tar command.
      $export_dir = $this->fileSystem->realpath('public://config-export');
      $archive_real_path = $this->fileSystem->realpath($archive_dir) . '/' . $archive_name;
      
      // Create tar.gz archive.
      $command = sprintf(
        'tar -czf %s -C %s %s',
        escapeshellarg($archive_real_path),
        escapeshellarg(dirname($export_dir)),
        escapeshellarg(basename($export_dir))
      );
      
      exec($command, $output, $return_var);
      
      if ($return_var !== 0 || !file_exists($archive_real_path)) {
        $this->logger->error('Failed to create archive: @command', ['@command' => $command]);
        return FALSE;
      }
      
      // Generate public URL.
      $archive_uri = $archive_dir . '/' . $archive_name;
      $url = \Drupal::service('file_url_generator')->generateAbsoluteString($archive_uri);
      
      $this->logger->info('Created downloadable archive: @url', ['@url' => $url]);
      
      return $url;
    }
    catch (\Exception $e) {
      $this->logger->error('Error creating archive: @message', ['@message' => $e->getMessage()]);
      return FALSE;
    }
  }

  /**
   * Clean up old archive files.
   *
   * @param int $max_age
   *   Maximum age in seconds. Default is 24 hours.
   */
  public function cleanupOldArchives($max_age = 86400) {
    try {
      $archive_dir = 'public://config-archives';
      $real_path = $this->fileSystem->realpath($archive_dir);
      
      if (!is_dir($real_path)) {
        return;
      }
      
      $files = glob($real_path . '/paragraph-types-export-*.tar.gz');
      $now = time();
      
      foreach ($files as $file) {
        if (($now - filemtime($file)) > $max_age) {
          unlink($file);
          $this->logger->info('Cleaned up old archive: @file', ['@file' => basename($file)]);
        }
      }
    }
    catch (\Exception $e) {
      $this->logger->error('Error cleaning up archives: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Extract uploaded archive and get available paragraph types.
   *
   * @param string $archive_path
   *   Path to the uploaded .tar.gz file.
   *
   * @return array
   *   Array with 'success', 'types' (available paragraph types), 
   *   'extract_dir' (path to extracted files), and 'errors'.
   */
  public function extractUploadedArchive(string $archive_path): array {
    $errors = [];
    
    try {
      // Create temporary extraction directory.
      $temp_dir = 'temporary://paragraph-import-' . time();
      $this->fileSystem->prepareDirectory($temp_dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
      $extract_path = $this->fileSystem->realpath($temp_dir);
      
      // Extract the archive.
      $command = sprintf(
        'tar -xzf %s -C %s',
        escapeshellarg($archive_path),
        escapeshellarg($extract_path)
      );
      
      exec($command, $output, $return_var);
      
      if ($return_var !== 0) {
        $errors[] = 'Failed to extract archive.';
        return ['success' => FALSE, 'types' => [], 'extract_dir' => '', 'errors' => $errors];
      }
      
      // Find the config-export directory within the extracted files.
      $config_dir = $extract_path . '/config-export';
      if (!is_dir($config_dir)) {
        $errors[] = 'Invalid archive: config-export directory not found.';
        return ['success' => FALSE, 'types' => [], 'extract_dir' => '', 'errors' => $errors];
      }
      
      // Create FileStorage for the extracted configs.
      $storage = new FileStorage($config_dir);
      
      // Get available paragraph types.
      $available = [];
      $all_configs = $storage->listAll('paragraphs.paragraphs_type');
      
      foreach ($all_configs as $config_name) {
        $type_id = str_replace('paragraphs.paragraphs_type.', '', $config_name);
        $config_data = $storage->read($config_name);
        $label = $config_data['label'] ?? $type_id;
        $available[$type_id] = $label;
      }
      
      if (empty($available)) {
        $errors[] = 'No paragraph types found in archive.';
        return ['success' => FALSE, 'types' => [], 'extract_dir' => '', 'errors' => $errors];
      }
      
      return [
        'success' => TRUE,
        'types' => $available,
        'extract_dir' => $config_dir,
        'errors' => [],
      ];
    }
    catch (\Exception $e) {
      $errors[] = 'Error extracting archive: ' . $e->getMessage();
      $this->logger->error('Error extracting archive: @message', ['@message' => $e->getMessage()]);
      return ['success' => FALSE, 'types' => [], 'extract_dir' => '', 'errors' => $errors];
    }
  }

  /**
   * Import paragraph types from an extracted archive directory.
   *
   * @param array $paragraph_types
   *   Array of paragraph type machine names to import.
   * @param string $extract_dir
   *   Path to the extracted config directory.
   * @param bool $overwrite
   *   Whether to overwrite existing configuration.
   *
   * @return array
   *   Result array with 'success' (bool) and 'imported' (array of config names).
   */
  public function importFromExtractedArchive(array $paragraph_types, string $extract_dir, bool $overwrite = TRUE): array {
    $imported = [];
    $errors = [];
    
    try {
      // Create FileStorage for the extracted directory.
      $import_storage = new FileStorage($extract_dir);
      
      foreach ($paragraph_types as $type) {
        try {
          $config_names = $this->getRelatedConfigFromStorage($type, $import_storage);
          
          foreach ($config_names as $config_name) {
            // Read from import storage.
            $config_data = $import_storage->read($config_name);
            
            if ($config_data !== FALSE) {
              // Check if config exists in active storage.
              $exists = $this->activeStorage->exists($config_name);
              
              if (!$exists || $overwrite) {
                // Write to active storage.
                $this->activeStorage->write($config_name, $config_data);
                $imported[] = $config_name;
                $this->logger->info('Imported config from archive: @config', ['@config' => $config_name]);
              }
              else {
                $this->logger->warning('Skipped existing config (overwrite disabled): @config', ['@config' => $config_name]);
              }
            }
          }
        }
        catch (\Exception $e) {
          $errors[] = "Error importing $type: " . $e->getMessage();
          $this->logger->error('Error importing paragraph type @type from archive: @message', [
            '@type' => $type,
            '@message' => $e->getMessage(),
          ]);
        }
      }
    }
    catch (\Exception $e) {
      $errors[] = 'Error reading from extracted archive: ' . $e->getMessage();
      $this->logger->error('Error importing from archive: @message', ['@message' => $e->getMessage()]);
    }
    
    return [
      'success' => empty($errors),
      'imported' => array_unique($imported),
      'errors' => $errors,
    ];
  }

  /**
   * Clean up temporary extraction directory.
   *
   * @param string $extract_dir
   *   Path to the extracted directory.
   */
  public function cleanupExtractedArchive(string $extract_dir) {
    try {
      // Remove the entire temporary directory.
      $temp_dir = dirname($extract_dir);
      $this->fileSystem->deleteRecursive($temp_dir);
      $this->logger->info('Cleaned up temporary extraction directory: @dir', ['@dir' => $temp_dir]);
    }
    catch (\Exception $e) {
      $this->logger->error('Error cleaning up extraction directory: @message', ['@message' => $e->getMessage()]);
    }
  }

}

