<?php

namespace Drupal\paragraph_type_manager\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\paragraph_type_manager\ParagraphTypeConfigManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for exporting paragraph types.
 */
class ParagraphTypeExportForm extends FormBase {

  /**
   * The paragraph type config manager.
   *
   * @var \Drupal\paragraph_type_manager\ParagraphTypeConfigManager
   */
  protected $configManager;

  /**
   * Constructs a ParagraphTypeExportForm object.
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
    return 'paragraph_type_export_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $paragraph_types = $this->configManager->getAllParagraphTypes();

    if (empty($paragraph_types)) {
      $form['message'] = [
        '#markup' => $this->t('No paragraph types available to export.'),
      ];
      return $form;
    }

    // Pantheon detection.
    if ($this->configManager->isUsingAlternativeStorage()) {
      $form['pantheon_notice'] = [
        '#markup' => '<div class="messages messages--warning">' . 
          $this->t('<strong>Pantheon Environment Detected:</strong> Exports will be saved to <code>@dir</code> (writable location). After export, you can download these files via SFTP and commit them to <code>config/sync</code> in your Git repository.', [
            '@dir' => $this->configManager->getExportDirectory(),
          ]) . 
          '</div>',
      ];
    }

    $form['description'] = [
      '#markup' => $this->t('<p>Select the paragraph types you want to export. All related configuration (fields, displays, etc.) will be exported to: <strong>@dir</strong></p>', [
        '@dir' => $this->configManager->getExportDirectory(),
      ]),
    ];

    $form['paragraph_types'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Paragraph Types'),
      '#options' => $paragraph_types,
      '#description' => $this->t('Select the paragraph types to export.'),
      '#required' => TRUE,
    ];

    $form['include_host_fields'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Include host entity reference fields'),
      '#description' => $this->t('If checked, entity reference fields on nodes (and other host entities) that reference these paragraph types will also be exported.'),
      '#default_value' => FALSE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Export Selected Types'),
      '#button_type' => 'primary',
    ];

    // Attach admin CSS.
    $form['#attached']['library'][] = 'paragraph_type_manager/admin';

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $selected_types = array_filter($form_state->getValue('paragraph_types'));
    
    if (empty($selected_types)) {
      $form_state->setErrorByName('paragraph_types', $this->t('Please select at least one paragraph type to export.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $selected_types = array_filter($form_state->getValue('paragraph_types'));
    $include_host_fields = (bool) $form_state->getValue('include_host_fields');

    // Use batch processing for better UX with many types.
    if (count($selected_types) > 3) {
      $this->exportBatch($selected_types, $include_host_fields);
    }
    else {
      $this->exportDirect($selected_types, $include_host_fields);
    }
  }

  /**
   * Export paragraph types directly (for small number of types).
   *
   * @param array $selected_types
   *   Array of paragraph type machine names.
   * @param bool $include_host_fields
   *   Whether to include host entity fields.
   */
  protected function exportDirect(array $selected_types, bool $include_host_fields) {
    $result = $this->configManager->exportParagraphTypes($selected_types, $include_host_fields);

    if ($result['success']) {
      $this->messenger()->addStatus($this->t('Successfully exported @count configuration items to @dir', [
        '@count' => count($result['exported']),
        '@dir' => $result['directory'],
      ]));
      
      if (!empty($result['exported'])) {
        $this->messenger()->addStatus($this->t('Exported configs: @configs', [
          '@configs' => implode(', ', array_slice($result['exported'], 0, 10)) . (count($result['exported']) > 10 ? '...' : ''),
        ]));
      }
      
      // Pantheon-specific instructions with download link.
      if ($result['is_pantheon']) {
        // Clean up old archives first.
        $this->configManager->cleanupOldArchives();
        
        // Create downloadable archive.
        $download_url = $this->configManager->createDownloadableArchive($result['exported']);
        
        if ($download_url) {
          $this->messenger()->addStatus($this->t('<strong>✅ Download Ready!</strong><br><a href="@url" class="button button--primary" download>Download Config Archive (.tar.gz)</a><br><small>Archive will be available for 24 hours</small>', [
            '@url' => $download_url,
          ]));
        }
        
        $this->messenger()->addWarning($this->t('<strong>Pantheon Next Steps:</strong><ol><li><strong>Download the archive above</strong> (or use SFTP/terminus rsync from <code>@dir</code>)</li><li>Extract archive locally</li><li>Copy files to your local <code>config/sync</code> directory</li><li>Commit to Git: <code>git add config/sync && git commit -m "Export paragraph types"</code></li><li>Push to deploy: <code>git push</code></li></ol>', [
          '@dir' => $result['directory'],
        ]));
      }
    }
    else {
      $this->messenger()->addError($this->t('Some errors occurred during export:'));
      foreach ($result['errors'] as $error) {
        $this->messenger()->addError($error);
      }
    }
  }

  /**
   * Export paragraph types using batch API.
   *
   * @param array $selected_types
   *   Array of paragraph type machine names.
   * @param bool $include_host_fields
   *   Whether to include host entity fields.
   */
  protected function exportBatch(array $selected_types, bool $include_host_fields) {
    $operations = [];
    
    foreach ($selected_types as $type) {
      $operations[] = [
        [$this, 'exportBatchOperation'],
        [$type, $include_host_fields],
      ];
    }

    $batch = [
      'title' => $this->t('Exporting Paragraph Types'),
      'operations' => $operations,
      'finished' => [$this, 'exportBatchFinished'],
      'progressive' => TRUE,
    ];

    batch_set($batch);
  }

  /**
   * Batch operation callback for exporting a single paragraph type.
   *
   * @param string $type
   *   The paragraph type machine name.
   * @param bool $include_host_fields
   *   Whether to include host entity fields.
   * @param array $context
   *   The batch context.
   */
  public function exportBatchOperation($type, $include_host_fields, array &$context) {
    $result = $this->configManager->exportParagraphTypes([$type], $include_host_fields);
    
    if (!isset($context['results']['exported'])) {
      $context['results']['exported'] = [];
      $context['results']['errors'] = [];
    }
    
    $context['results']['exported'] = array_merge($context['results']['exported'], $result['exported']);
    $context['results']['errors'] = array_merge($context['results']['errors'], $result['errors']);
    
    $context['message'] = $this->t('Exporting paragraph type: @type', ['@type' => $type]);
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
  public function exportBatchFinished($success, array $results, array $operations) {
    if ($success) {
      $exported_count = count($results['exported'] ?? []);
      $this->messenger()->addStatus($this->t('Successfully exported @count configuration items.', [
        '@count' => $exported_count,
      ]));
      
      // Create download link if on Pantheon.
      if ($this->configManager->isUsingAlternativeStorage() && !empty($results['exported'])) {
        $this->configManager->cleanupOldArchives();
        $download_url = $this->configManager->createDownloadableArchive($results['exported']);
        
        if ($download_url) {
          $this->messenger()->addStatus($this->t('<strong>✅ Download Ready!</strong><br><a href="@url" class="button button--primary" download>Download Config Archive (.tar.gz)</a><br><small>Archive will be available for 24 hours</small>', [
            '@url' => $download_url,
          ]));
          
          $this->messenger()->addWarning($this->t('<strong>Pantheon Next Steps:</strong><ol><li>Download the archive above</li><li>Extract it locally</li><li>Copy files to <code>config/sync</code></li><li>Commit to Git and push</li></ol>'));
        }
      }
      
      if (!empty($results['errors'])) {
        $this->messenger()->addWarning($this->t('Some warnings occurred:'));
        foreach ($results['errors'] as $error) {
          $this->messenger()->addWarning($error);
        }
      }
    }
    else {
      $this->messenger()->addError($this->t('The export process encountered errors.'));
    }
  }

}

