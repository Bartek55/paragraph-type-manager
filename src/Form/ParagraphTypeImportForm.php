<?php

namespace Drupal\paragraph_type_manager\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\paragraph_type_manager\ParagraphTypeConfigManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for importing paragraph types.
 */
class ParagraphTypeImportForm extends ConfirmFormBase {

  /**
   * The paragraph type config manager.
   *
   * @var \Drupal\paragraph_type_manager\ParagraphTypeConfigManager
   */
  protected $configManager;

  /**
   * Constructs a ParagraphTypeImportForm object.
   *
   * @param \Drupal\paragraph_type_manager\ParagraphTypeConfigManager $config_manager
   *   The paragraph type config manager.
   */
  public function __construct(ParagraphTypeConfigManager $config_manager) {
    $this->configManager = $config_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('paragraph_type_manager.config_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'paragraph_type_import_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to import the selected paragraph types?');
  }

  /**
   * {@inheritdoc}
   */
  public function getDescription() {
    return $this->t('This will import the selected paragraph types and their related configuration. Existing configuration will be overwritten.');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('paragraph_type_manager.import');
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Attach admin CSS.
    $form['#attached']['library'][] = 'paragraph_type_manager/admin';
    
    // Check if user explicitly wants to upload (via URL parameter).
    $request = \Drupal::request();
    $force_upload = $request->query->get('upload') === '1';

    // Check if we're importing from an uploaded archive.
    $from_upload = $form_state->get('from_upload');
    $uploaded_types = $form_state->get('uploaded_types');
    $extract_dir = $form_state->get('extract_dir');

    // If we have uploaded types, use those.
    if ($from_upload && !empty($uploaded_types)) {
      // Automatically select all types from uploaded archive (no need to ask user).
      if (!$form_state->has('paragraph_types_selected')) {
        // Auto-select all types from the archive.
        $all_type_keys = array_keys($uploaded_types);
        $form_state->set('paragraph_types_selected', $all_type_keys);
      }
      // Show the confirmation form with custom description.
      $form = parent::buildForm($form, $form_state);
      
      // Add detailed information about what will be imported.
      $selected_types = $form_state->get('paragraph_types_selected');
      $type_labels = [];
      foreach ($selected_types as $type_key) {
        if (isset($uploaded_types[$type_key])) {
          $type_labels[] = $uploaded_types[$type_key];
        }
      }
      
      $form['import_info'] = [
        '#markup' => '<div class="messages messages--status">' . 
          $this->t('The following <strong>@count paragraph type(s)</strong> from the uploaded archive will be imported:<br><em>@types</em><br><br>These will be <strong>CREATED</strong> if they don\'t exist, or <strong>UPDATED</strong> if they already exist.', [
            '@count' => count($type_labels),
            '@types' => implode(', ', $type_labels),
          ]) . 
          '</div>',
        '#weight' => -10,
      ];
      
      return $form;
    }

    // If user explicitly requested upload form, show it.
    if ($force_upload) {
      return $this->buildUploadForm($form, $form_state);
    }

    // Otherwise, check for types in storage directories.
    $available_imports = $this->configManager->getAvailableImports();
    $available_alternative = $this->configManager->getAvailableImportsFromAlternative();

    // If no types available in directories, show upload form.
    if (empty($available_imports) && empty($available_alternative)) {
      return $this->buildUploadForm($form, $form_state);
    }

    // If we haven't confirmed yet, show the selection form.
    if (!$form_state->has('paragraph_types_selected')) {
      return $this->buildSelectionForm($form, $form_state, $available_imports, $available_alternative);
    }

    // Otherwise, show the confirmation form.
    return parent::buildForm($form, $form_state);
  }

  /**
   * Build the upload form for uploading an archive.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array
   *   The form array.
   */
  protected function buildUploadForm(array $form, FormStateInterface $form_state) {
    $form['description'] = [
      '#markup' => $this->t('<h3>Import Paragraph Types from Archive</h3><p>Upload a .tar.gz archive file exported from another environment (e.g., DEV) to import paragraph types.</p><p><strong>ALL paragraph types in the archive will be automatically imported.</strong> They will be CREATED if they don\'t exist, or UPDATED if they already exist.</p>'),
    ];

    $form['info'] = [
      '#markup' => '<div class="messages messages--status">' . 
        $this->t('No paragraph type configurations found in the sync directory. Upload an archive to import paragraph types from DEV or another environment.') . 
        '</div>',
    ];

    $form['archive_file'] = [
      '#type' => 'file',
      '#title' => $this->t('Upload Archive File'),
      '#description' => $this->t('Upload a .tar.gz file containing exported paragraph types (e.g., paragraph-types-export-2024-01-15.tar.gz)'),
      '#upload_validators' => [
        'file_validate_extensions' => ['tar.gz gz'],
      ],
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['upload'] = [
      '#type' => 'submit',
      '#value' => $this->t('Upload and Continue'),
      '#button_type' => 'primary',
      '#submit' => ['::submitUpload'],
    ];

    return $form;
  }

  /**
   * Build selection form for uploaded archive types.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array $uploaded_types
   *   Available paragraph types from uploaded archive.
   *
   * @return array
   *   The form array.
   */
  protected function buildUploadSelectionForm(array $form, FormStateInterface $form_state, array $uploaded_types) {
    $form['description'] = [
      '#markup' => $this->t('<h3>Select Paragraph Types to Import</h3><p>Choose which paragraph types from the uploaded archive you want to import.</p>'),
    ];

    $form['info'] = [
      '#markup' => '<div class="messages messages--status">' . 
        $this->t('These paragraph types will be <strong>CREATED</strong> if they don\'t exist on this site, or <strong>UPDATED</strong> if they already exist.') . 
        '</div>',
    ];

    $form['warning'] = [
      '#markup' => '<div class="messages messages--warning">' . 
        $this->t('<strong>Warning:</strong> Importing will overwrite any existing paragraph types with the same machine name.') . 
        '</div>',
    ];

    $form['paragraph_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Available Paragraph Types from Archive'),
      '#options' => $uploaded_types,
      '#description' => $this->t('Select the paragraph types to import.'),
      '#required' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Import Selected Types'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cancel and Upload Different File'),
      '#submit' => ['::submitCancel'],
      '#limit_validation_errors' => [],
    ];

    return $form;
  }

  /**
   * Build the selection form for choosing paragraph types to import.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array $available_imports
   *   Available paragraph types to import from sync.
   * @param array $available_alternative
   *   Available paragraph types to import from alternative storage.
   *
   * @return array
   *   The form array.
   */
  protected function buildSelectionForm(array $form, FormStateInterface $form_state, array $available_imports, array $available_alternative) {
    // Add "Import from Archive" button at the top
    $form['upload_option_container'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['import-options-container']],
      '#weight' => -100,
    ];
    
    $form['upload_option_container']['title'] = [
      '#markup' => '<h3>' . $this->t('Import from Archive File') . '</h3>',
    ];
    
    $form['upload_option_container']['description'] = [
      '#markup' => '<p>' . $this->t('Upload a .tar.gz archive exported from another environment (e.g., DEV) to automatically import all paragraph types.') . '</p>',
    ];
    
    $form['upload_option_container']['button'] = [
      '#markup' => '<a href="' . \Drupal::request()->getRequestUri() . '?upload=1' . '" class="import-archive-button">' . 
        $this->t('Import from Archive File') . 
        '</a>',
    ];
    
    $form['divider'] = [
      '#markup' => '<div class="import-option-divider"><span>' . $this->t('OR') . '</span></div>',
      '#weight' => -50,
    ];

    $form['description'] = [
      '#markup' => '<h3>' . $this->t('Import from Configuration Directory') . '</h3><p>' . $this->t('Select paragraph types from the existing configuration directory on this server.') . '</p>',
      '#weight' => -40,
    ];

    $form['warning'] = [
      '#markup' => '<div class="messages messages--warning">' . $this->t('<strong>Warning:</strong> Importing will overwrite any existing paragraph types with the same machine name.') . '</div>',
    ];

    // Show import source selector if both are available.
    if (!empty($available_imports) && !empty($available_alternative)) {
      $form['import_source'] = [
        '#type' => 'radios',
        '#title' => $this->t('Import Source'),
        '#options' => [
          'sync' => $this->t('Standard Config Sync Directory (config/sync)'),
          'alternative' => $this->t('Alternative Storage (@dir)', ['@dir' => $this->configManager->getExportDirectory()]),
        ],
        '#default_value' => 'sync',
        '#required' => TRUE,
        '#ajax' => [
          'callback' => [$this, 'updateParagraphTypeOptions'],
          'wrapper' => 'paragraph-types-wrapper',
        ],
      ];
    }
    elseif (!empty($available_alternative)) {
      // Only alternative storage available.
      $form['import_source'] = [
        '#type' => 'value',
        '#value' => 'alternative',
      ];
      $form['alt_notice'] = [
        '#markup' => '<div class="messages messages--status">' . 
          $this->t('Importing from alternative storage: <code>@dir</code>', [
            '@dir' => $this->configManager->getExportDirectory(),
          ]) . 
          '</div>',
      ];
    }
    else {
      $form['import_source'] = [
        '#type' => 'value',
        '#value' => 'sync',
      ];
    }

    // Get the current import source.
    $import_source = $form_state->getValue('import_source', 'sync');
    $options = ($import_source === 'alternative') ? $available_alternative : $available_imports;

    $form['paragraph_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Available Paragraph Types'),
      '#options' => $options,
      '#description' => $this->t('Select the paragraph types to import.'),
      '#required' => TRUE,
      '#prefix' => '<div id="paragraph-types-wrapper">',
      '#suffix' => '</div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Import Selected Types'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * AJAX callback to update paragraph type options.
   */
  public function updateParagraphTypeOptions(array &$form, FormStateInterface $form_state) {
    return $form['paragraph_types'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Only validate selection if we're in selection mode and have the paragraph_types field.
    if (!$form_state->has('paragraph_types_selected') && isset($form['paragraph_types'])) {
      $selected_types = array_filter($form_state->getValue('paragraph_types', []));
      
      if (empty($selected_types)) {
        $form_state->setErrorByName('paragraph_types', $this->t('Please select at least one paragraph type to import.'));
      }
    }
  }

  /**
   * Submit handler for upload form.
   */
  public function submitUpload(array &$form, FormStateInterface $form_state) {
    $all_files = $this->getRequest()->files->get('files', []);
    $file = $all_files['archive_file'] ?? NULL;

    if (!$file) {
      $this->messenger()->addError($this->t('Please select a file to upload.'));
      $form_state->setRebuild(TRUE);
      return;
    }

    // Get the uploaded file path.
    $file_path = $file->getRealPath();

    // Extract the archive and get available types.
    $result = $this->configManager->extractUploadedArchive($file_path);

    if (!$result['success']) {
      foreach ($result['errors'] as $error) {
        $this->messenger()->addError($error);
      }
      $form_state->setRebuild(TRUE);
      return;
    }

    // Store the extracted info in form state.
    $form_state->set('from_upload', TRUE);
    $form_state->set('uploaded_types', $result['types']);
    $form_state->set('extract_dir', $result['extract_dir']);
    $form_state->setRebuild(TRUE);

    $this->messenger()->addStatus($this->t('Archive uploaded successfully. Found @count paragraph type(s).', [
      '@count' => count($result['types']),
    ]));
  }

  /**
   * Submit handler for cancel button.
   */
  public function submitCancel(array &$form, FormStateInterface $form_state) {
    // Clean up extracted files if they exist.
    $extract_dir = $form_state->get('extract_dir');
    if ($extract_dir) {
      $this->configManager->cleanupExtractedArchive($extract_dir);
    }

    // Clear upload-related form state.
    $form_state->set('from_upload', NULL);
    $form_state->set('uploaded_types', NULL);
    $form_state->set('extract_dir', NULL);
    $form_state->setRebuild(TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // If we haven't stored the selection yet, do that and rebuild for confirmation.
    if (!$form_state->has('paragraph_types_selected')) {
      $selected_types = array_filter($form_state->getValue('paragraph_types'));
      $import_source = $form_state->getValue('import_source', 'sync');
      $form_state->set('paragraph_types_selected', $selected_types);
      $form_state->set('import_source', $import_source);
      $form_state->setRebuild(TRUE);
      return;
    }

    // Get the selected types and source from storage.
    $selected_types = $form_state->get('paragraph_types_selected');
    $from_upload = $form_state->get('from_upload');
    $extract_dir = $form_state->get('extract_dir');

    // Import from uploaded archive.
    if ($from_upload && $extract_dir) {
      $this->importFromUpload($selected_types, $extract_dir);
      // Clean up extracted files.
      $this->configManager->cleanupExtractedArchive($extract_dir);
      $form_state->set('extract_dir', NULL);
    }
    else {
      // Import from config directories.
      $import_source = $form_state->get('import_source');
      $from_alternative = ($import_source === 'alternative');

      // Use batch processing for better UX with many types.
      if (count($selected_types) > 3) {
        $this->importBatch($selected_types, $from_alternative);
      }
      else {
        $this->importDirect($selected_types, $from_alternative);
      }
    }

    // Clear the rebuild flag.
    $form_state->setRebuild(FALSE);
  }

  /**
   * Import paragraph types directly (for small number of types).
   *
   * @param array $selected_types
   *   Array of paragraph type machine names.
   * @param bool $from_alternative
   *   Whether to import from alternative storage.
   */
  protected function importDirect(array $selected_types, bool $from_alternative = FALSE) {
    $result = $this->configManager->importParagraphTypes($selected_types, TRUE, $from_alternative);

    if ($result['success']) {
      $this->messenger()->addStatus($this->t('Successfully imported @count configuration items for the selected paragraph types.', [
        '@count' => count($result['imported']),
      ]));
      
      if (!empty($result['imported'])) {
        $this->messenger()->addStatus($this->t('Imported configs: @configs', [
          '@configs' => implode(', ', array_slice($result['imported'], 0, 10)) . (count($result['imported']) > 10 ? '...' : ''),
        ]));
      }
      
      // Clear caches after import.
      drupal_flush_all_caches();
      $this->messenger()->addStatus($this->t('Caches cleared.'));
    }
    else {
      $this->messenger()->addError($this->t('Some errors occurred during import:'));
      foreach ($result['errors'] as $error) {
        $this->messenger()->addError($error);
      }
    }
  }

  /**
   * Import paragraph types using batch API.
   *
   * @param array $selected_types
   *   Array of paragraph type machine names.
   * @param bool $from_alternative
   *   Whether to import from alternative storage.
   */
  protected function importBatch(array $selected_types, bool $from_alternative = FALSE) {
    $operations = [];
    
    foreach ($selected_types as $type) {
      $operations[] = [
        [$this, 'importBatchOperation'],
        [$type, $from_alternative],
      ];
    }

    // Add a final operation to clear caches.
    $operations[] = [
      [$this, 'clearCachesBatchOperation'],
      [],
    ];

    $batch = [
      'title' => $this->t('Importing Paragraph Types'),
      'operations' => $operations,
      'finished' => [$this, 'importBatchFinished'],
      'progressive' => TRUE,
    ];

    batch_set($batch);
  }

  /**
   * Batch operation callback for importing a single paragraph type.
   *
   * @param string $type
   *   The paragraph type machine name.
   * @param bool $from_alternative
   *   Whether to import from alternative storage.
   * @param array $context
   *   The batch context.
   */
  public function importBatchOperation($type, $from_alternative, array &$context) {
    $result = $this->configManager->importParagraphTypes([$type], TRUE, $from_alternative);
    
    if (!isset($context['results']['imported'])) {
      $context['results']['imported'] = [];
      $context['results']['errors'] = [];
    }
    
    $context['results']['imported'] = array_merge($context['results']['imported'], $result['imported']);
    $context['results']['errors'] = array_merge($context['results']['errors'], $result['errors']);
    
    $context['message'] = $this->t('Importing paragraph type: @type', ['@type' => $type]);
  }

  /**
   * Batch operation callback for clearing caches.
   *
   * @param array $context
   *   The batch context.
   */
  public function clearCachesBatchOperation(array &$context) {
    drupal_flush_all_caches();
    $context['message'] = $this->t('Clearing caches...');
  }

  /**
   * Batch finished callback.
   *
   * @param bool $success
   *   Whether the batch completed successfully.
   * @param array $results
   *   The batch results.
   * @param array $operations
   *   The operations that were performed.
   */
  public function importBatchFinished($success, array $results, array $operations) {
    if ($success) {
      $imported_count = count($results['imported'] ?? []);
      $this->messenger()->addStatus($this->t('Successfully imported @count configuration items.', [
        '@count' => $imported_count,
      ]));
      $this->messenger()->addStatus($this->t('Caches cleared.'));
      
      if (!empty($results['errors'])) {
        $this->messenger()->addWarning($this->t('Some warnings occurred:'));
        foreach ($results['errors'] as $error) {
          $this->messenger()->addWarning($error);
        }
      }
    }
    else {
      $this->messenger()->addError($this->t('The import process encountered errors.'));
    }
  }

  /**
   * Import paragraph types from uploaded archive.
   *
   * @param array $selected_types
   *   Array of paragraph type machine names.
   * @param string $extract_dir
   *   Path to the extracted archive directory.
   */
  protected function importFromUpload(array $selected_types, string $extract_dir) {
    $result = $this->configManager->importFromExtractedArchive($selected_types, $extract_dir, TRUE);

    if ($result['success']) {
      $this->messenger()->addStatus($this->t('Successfully imported @count configuration items from uploaded archive.', [
        '@count' => count($result['imported']),
      ]));
      
      if (!empty($result['imported'])) {
        $this->messenger()->addStatus($this->t('Imported configs: @configs', [
          '@configs' => implode(', ', array_slice($result['imported'], 0, 10)) . (count($result['imported']) > 10 ? '...' : ''),
        ]));
      }
      
      // Clear caches after import.
      drupal_flush_all_caches();
      $this->messenger()->addStatus($this->t('Caches cleared.'));
    }
    else {
      $this->messenger()->addError($this->t('Some errors occurred during import:'));
      foreach ($result['errors'] as $error) {
        $this->messenger()->addError($error);
      }
    }
  }

}

