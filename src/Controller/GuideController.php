<?php

namespace Drupal\paragraph_type_manager\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\paragraph_type_manager\ParagraphTypeConfigManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for displaying the Paragraph Type Manager guide.
 */
class GuideController extends ControllerBase {

  /**
   * The paragraph type config manager.
   *
   * @var \Drupal\paragraph_type_manager\ParagraphTypeConfigManager
   */
  protected $configManager;

  /**
   * Constructs a GuideController object.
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
   * Displays the guide page.
   *
   * @return array
   *   Render array for the guide page.
   */
  public function guide() {
    // Get current paragraph types count.
    $paragraph_types = $this->configManager->getAllParagraphTypes();
    $types_count = count($paragraph_types);
    $available_imports = $this->configManager->getAvailableImports();
    $imports_count = count($available_imports);

    // Create links.
    $export_link = Link::fromTextAndUrl(
      $this->t('Export Paragraph Types'),
      Url::fromRoute('paragraph_type_manager.export')
    );
    $import_link = Link::fromTextAndUrl(
      $this->t('Import Paragraph Types'),
      Url::fromRoute('paragraph_type_manager.import')
    );
    $create_paragraph_link = Link::fromTextAndUrl(
      $this->t('Create Paragraph Types'),
      Url::fromUri('internal:/admin/structure/paragraphs_type')
    );

    $build = [];

    // Header.
    $build['header'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['paragraph-manager-header']],
      'title' => [
        '#markup' => '<h2>' . $this->t('Paragraph Type Manager') . '</h2>',
      ],
      'description' => [
        '#markup' => '<p class="description">' . $this->t('A comprehensive tool for managing paragraph types across Drupal 10 and 11 environments. Selectively export and import paragraph types with all related configuration through both Admin UI and Drush commands.') . '</p>',
      ],
      'author' => [
        '#markup' => '<p><strong>Author:</strong> Bartek Trociuk | <strong>Repository:</strong> <a href="https://github.com/Bartek55/paragraph-type-manager" target="_blank" rel="noopener">github.com/Bartek55/paragraph-type-manager</a></p>',
      ],
    ];

    // Quick stats.
    $build['stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['paragraph-manager-stats', 'messages', 'messages--status']],
      '#markup' => '<strong>' . $this->t('Current Status:') . '</strong> ' .
        $this->t('@types paragraph type(s) available to export', ['@types' => $types_count]) . ' | ' .
        $this->t('@imports paragraph type(s) available to import', ['@imports' => $imports_count]),
    ];

    // Quick actions.
    $build['actions'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['paragraph-manager-actions']],
      'title' => [
        '#markup' => '<h3>' . $this->t('Quick Actions') . '</h3>',
      ],
      'links' => [
        '#theme' => 'item_list',
        '#items' => [
          $export_link->toRenderable(),
          $import_link->toRenderable(),
          $create_paragraph_link->toRenderable(),
        ],
        '#attributes' => ['class' => ['action-links']],
      ],
    ];

    // Guide sections.
    $build['guide'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['paragraph-manager-guide']],
    ];

    // Overview section.
    $build['guide']['overview'] = [
      '#type' => 'details',
      '#title' => $this->t('📖 Overview & Features'),
      '#open' => TRUE,
      'content' => [
        '#markup' => $this->getOverviewContent(),
      ],
    ];

    // Admin UI Guide.
    $build['guide']['ui_guide'] = [
      '#type' => 'details',
      '#title' => $this->t('🖥️ Admin UI Usage Guide'),
      '#open' => TRUE,
      'content' => [
        '#markup' => $this->getUiGuideContent(),
      ],
    ];

    // Drush Guide.
    $build['guide']['drush_guide'] = [
      '#type' => 'details',
      '#title' => $this->t('⌨️ Drush Commands Guide'),
      '#open' => TRUE,
      'content' => [
        '#markup' => $this->getDrushGuideContent(),
      ],
    ];

    // Workflow Examples.
    $build['guide']['workflow'] = [
      '#type' => 'details',
      '#title' => $this->t('🔄 Workflow Examples'),
      '#open' => FALSE,
      'content' => [
        '#markup' => $this->getWorkflowContent(),
      ],
    ];

    // What Gets Exported/Imported.
    $build['guide']['configs'] = [
      '#type' => 'details',
      '#title' => $this->t('📦 What Gets Exported/Imported'),
      '#open' => FALSE,
      'content' => [
        '#markup' => $this->getConfigsContent(),
      ],
    ];

    // Troubleshooting.
    $build['guide']['troubleshooting'] = [
      '#type' => 'details',
      '#title' => $this->t('🔧 Troubleshooting & Tips'),
      '#open' => FALSE,
      'content' => [
        '#markup' => $this->getTroubleshootingContent(),
      ],
    ];

    // Add CSS.
    $build['#attached']['library'][] = 'paragraph_type_manager/admin';

    return $build;
  }

  /**
   * Get overview content.
   */
  protected function getOverviewContent() {
    return '
      <div class="guide-section">
        <h4>What This Module Does</h4>
        <p>The Paragraph Type Manager module streamlines the deployment of paragraph types across multiple Drupal environments (local, dev, staging, production). It automatically handles all related configuration including fields, displays, and storage.</p>
        
        <h4>Key Features</h4>
        <ul>
          <li><strong>Selective Export/Import:</strong> Choose specific paragraph types or handle all at once</li>
          <li><strong>Comprehensive Config Handling:</strong> Automatically includes fields, displays, and storage</li>
          <li><strong>Dual Interface:</strong> Both Admin UI and Drush commands available</li>
          <li><strong>Batch Processing:</strong> Efficient handling of multiple paragraph types</li>
          <li><strong>Config Sync Integration:</strong> Works with Drupal\'s standard config/sync directory</li>
          <li><strong>Overwrite Support:</strong> Safely update existing configurations</li>
          <li><strong>Host Field Option:</strong> Optionally include entity reference fields from host entities</li>
          <li><strong>Version Compatible:</strong> Works with both Drupal 10 and Drupal 11</li>
        </ul>

        <h4>When to Use This Module</h4>
        <ul>
          <li>Deploying new paragraph types from development to production</li>
          <li>Synchronizing paragraph types across multiple environments</li>
          <li>Backing up paragraph type configurations to version control</li>
          <li>Moving paragraph types between different Drupal installations</li>
        </ul>
      </div>
    ';
  }

  /**
   * Get Admin UI guide content.
   */
  protected function getUiGuideContent() {
    return '
      <div class="guide-section">
        <h4>Exporting Paragraph Types</h4>
        <ol>
          <li>Navigate to <strong>Configuration → Development → Paragraph Type Manager</strong></li>
          <li>Click <strong>"Export Paragraph Types"</strong> tab or link</li>
          <li>Select the checkbox(es) for the paragraph type(s) you want to export</li>
          <li><em>(Optional)</em> Check <strong>"Include host entity reference fields"</strong> if you want to export fields from nodes/other entities that reference these paragraph types</li>
          <li>Click <strong>"Export Selected Types"</strong> button</li>
          <li>You\'ll see a success message showing how many configuration items were exported</li>
          <li>The configurations are now saved in your <code>config/sync</code> directory</li>
        </ol>

        <div class="messages messages--status">
          <strong>💡 Tip:</strong> After exporting, commit the config files to your Git repository so they can be deployed to other environments.
        </div>

        <h4>Importing Paragraph Types</h4>
        <ol>
          <li>Navigate to <strong>Configuration → Development → Paragraph Type Manager</strong></li>
          <li>Click <strong>"Import Paragraph Types"</strong> tab or link</li>
          <li>You\'ll see a list of paragraph types available in your config sync directory</li>
          <li>Select the checkbox(es) for the paragraph type(s) you want to import</li>
          <li>Review the <strong>warning</strong> that existing configurations will be overwritten</li>
          <li>Click <strong>"Import Selected Types"</strong> button</li>
          <li>Confirm the import on the confirmation page</li>
          <li>The system will import the configurations and automatically clear caches</li>
        </ol>

        <div class="messages messages--warning">
          <strong>⚠️ Warning:</strong> Importing will overwrite any existing paragraph types with the same machine name. Make sure you have backups before importing.
        </div>

        <h4>Example Scenario: Local to Production</h4>
        <p><strong>On Local Development:</strong></p>
        <ol>
          <li>Create a new paragraph type called "Hero Banner" at <code>/admin/structure/paragraphs_type/add</code></li>
          <li>Add fields to it (image, title, description, CTA button)</li>
          <li>Configure the form and view displays</li>
          <li>Go to <strong>Paragraph Type Manager → Export</strong></li>
          <li>Select "Hero Banner" and click Export</li>
          <li>Commit: <code>git add config/sync && git commit -m "Add Hero Banner paragraph"</code></li>
        </ol>

        <p><strong>On Production:</strong></p>
        <ol>
          <li>Pull the code: <code>git pull</code></li>
          <li>Go to <strong>Paragraph Type Manager → Import</strong></li>
          <li>Select "Hero Banner" from the available imports</li>
          <li>Click Import and confirm</li>
          <li>Your paragraph type is now available on production!</li>
        </ol>
      </div>
    ';
  }

  /**
   * Get Drush guide content.
   */
  protected function getDrushGuideContent() {
    return '
      <div class="guide-section">
        <h4>Available Commands</h4>
        
        <div class="command-example">
          <h5>1. List Available Paragraph Types</h5>
          <p>Shows all paragraph types currently defined in your database.</p>
          <pre><code>drush paragraph-type:list
drush ptl              # Short alias
drush pt-list          # Alternative alias</code></pre>
          <p><strong>Output:</strong> A table showing machine names and labels of all paragraph types.</p>
        </div>

        <div class="command-example">
          <h5>2. Export Paragraph Types</h5>
          <p>Export selected or all paragraph types to the config sync directory.</p>
          
          <p><strong>Export all paragraph types:</strong></p>
          <pre><code>drush paragraph-type:export all
drush pte all          # Short alias</code></pre>
          
          <p><strong>Export specific paragraph types:</strong></p>
          <pre><code>drush paragraph-type:export hero_banner,text_block,testimonial</code></pre>
          <p class="help-text">Separate multiple types with commas (no spaces)</p>
          
          <p><strong>Export with host entity fields:</strong></p>
          <pre><code>drush paragraph-type:export all --include-host-fields</code></pre>
          <p class="help-text">This includes fields on nodes/other entities that reference these paragraphs</p>
        </div>

        <div class="command-example">
          <h5>3. Show Available Imports</h5>
          <p>Display paragraph types available in the config sync directory.</p>
          <pre><code>drush paragraph-type:available
drush pta              # Short alias</code></pre>
          <p><strong>Use this before importing</strong> to see what\'s available.</p>
        </div>

        <div class="command-example">
          <h5>4. Import Paragraph Types</h5>
          <p>Import selected or all paragraph types from the config sync directory.</p>
          
          <p><strong>Import all available types:</strong></p>
          <pre><code>drush paragraph-type:import all
drush pti all          # Short alias</code></pre>
          
          <p><strong>Import specific paragraph types:</strong></p>
          <pre><code>drush paragraph-type:import hero_banner,text_block</code></pre>
          
          <p><strong>Import without overwriting existing configs:</strong></p>
          <pre><code>drush paragraph-type:import all --no-overwrite</code></pre>
          <p class="help-text">This will skip any paragraph types that already exist</p>
        </div>

        <div class="messages messages--status">
          <strong>💡 Pro Tips:</strong>
          <ul>
            <li>Use <code>drush pta</code> before importing to verify what\'s available</li>
            <li>The import command will ask for confirmation before proceeding</li>
            <li>Caches are automatically cleared after import</li>
            <li>All commands provide detailed output showing what was processed</li>
          </ul>
        </div>

        <h4>Complete Workflow Example</h4>
        <pre><code># On Local Development
drush ptl                                    # List current types
drush pte all --include-host-fields          # Export all with host fields
git add config/sync
git commit -m "Export paragraph types"
git push

# On Production Server
git pull                                     # Get latest code
drush pta                                    # Check what\'s available
drush pti all                                # Import all types
# System asks: "Import and potentially overwrite 3 paragraph type(s)?"
# You respond: yes
# Output shows imported configs and cache clearing</code></pre>
      </div>
    ';
  }

  /**
   * Get workflow content.
   */
  protected function getWorkflowContent() {
    return '
      <div class="guide-section">
        <h4>Recommended Development Workflow</h4>
        
        <div class="workflow-step">
          <h5>Step 1: Local Development</h5>
          <ol>
            <li>Create and configure paragraph types through the Drupal UI</li>
            <li>Test the paragraph types with sample content</li>
            <li>Export using: <code>drush pte all --include-host-fields</code></li>
            <li>Verify exports: <code>ls config/sync/paragraphs.paragraphs_type.*</code></li>
            <li>Commit to version control: <code>git add config/sync && git commit -m "Message"</code></li>
            <li>Push to repository: <code>git push</code></li>
          </ol>
        </div>

        <div class="workflow-step">
          <h5>Step 2: Deploy to Development/Staging</h5>
          <ol>
            <li>Pull latest code: <code>git pull</code></li>
            <li>Check available imports: <code>drush pta</code></li>
            <li>Import: <code>drush pti all</code></li>
            <li>Test the imported paragraph types</li>
            <li>Verify forms and displays work correctly</li>
          </ol>
        </div>

        <div class="workflow-step">
          <h5>Step 3: Deploy to Production</h5>
          <ol>
            <li>Pull latest code: <code>git pull</code></li>
            <li>Review what will be imported: <code>drush pta</code></li>
            <li>Import: <code>drush pti all</code></li>
            <li>Verify the paragraph types are working</li>
            <li>Clear all caches (done automatically during import)</li>
          </ol>
        </div>

        <h4>Continuous Deployment Integration</h4>
        <p>Add to your deployment script:</p>
        <pre><code>#!/bin/bash
# deploy.sh

git pull
composer install --no-dev
drush updb -y                    # Run database updates
drush pti all                    # Import paragraph types
drush cim -y                     # Import other config
drush cr                         # Clear cache
</code></pre>

        <h4>Selective Import Workflow</h4>
        <p>When you only want to deploy specific paragraph types:</p>
        <ol>
          <li>Identify the types: <code>drush pta</code></li>
          <li>Import only what you need: <code>drush pti hero_banner,call_to_action</code></li>
          <li>This prevents accidental changes to other paragraph types</li>
        </ol>
      </div>
    ';
  }

  /**
   * Get configs content.
   */
  protected function getConfigsContent() {
    return '
      <div class="guide-section">
        <h4>Configuration Files Included</h4>
        <p>When you export a paragraph type, the module automatically includes all related configuration:</p>

        <div class="config-type">
          <h5>1. Paragraph Type Entity</h5>
          <p><code>paragraphs.paragraphs_type.{MACHINE_NAME}.yml</code></p>
          <p class="help-text">The paragraph type definition itself with label, description, and settings.</p>
        </div>

        <div class="config-type">
          <h5>2. Field Storage</h5>
          <p><code>field.storage.paragraph.{FIELD_NAME}.yml</code></p>
          <p class="help-text">Field storage definitions for all fields on the paragraph type.</p>
        </div>

        <div class="config-type">
          <h5>3. Field Instances</h5>
          <p><code>field.field.paragraph.{TYPE}.{FIELD_NAME}.yml</code></p>
          <p class="help-text">Field configuration for each field attached to the paragraph type.</p>
        </div>

        <div class="config-type">
          <h5>4. Form Displays</h5>
          <p><code>core.entity_form_display.paragraph.{TYPE}.{MODE}.yml</code></p>
          <p class="help-text">Form display configuration (default, custom modes) - how fields appear when editing.</p>
        </div>

        <div class="config-type">
          <h5>5. View Displays</h5>
          <p><code>core.entity_view_display.paragraph.{TYPE}.{MODE}.yml</code></p>
          <p class="help-text">View display configuration (default, teaser, custom modes) - how fields appear when rendered.</p>
        </div>

        <div class="config-type">
          <h5>6. Host Entity Fields (Optional)</h5>
          <p><code>field.field.node.{CONTENT_TYPE}.{PARAGRAPH_FIELD}.yml</code></p>
          <p><code>field.storage.node.{PARAGRAPH_FIELD}.yml</code></p>
          <p class="help-text">Entity reference fields on nodes/other entities that reference these paragraph types (when --include-host-fields is used).</p>
        </div>

        <h4>Example: "Hero Banner" Paragraph Type</h4>
        <p>Exporting a "hero_banner" paragraph type with title, image, and description fields would create:</p>
        <ul>
          <li><code>paragraphs.paragraphs_type.hero_banner.yml</code></li>
          <li><code>field.storage.paragraph.field_hero_title.yml</code></li>
          <li><code>field.storage.paragraph.field_hero_image.yml</code></li>
          <li><code>field.storage.paragraph.field_hero_description.yml</code></li>
          <li><code>field.field.paragraph.hero_banner.field_hero_title.yml</code></li>
          <li><code>field.field.paragraph.hero_banner.field_hero_image.yml</code></li>
          <li><code>field.field.paragraph.hero_banner.field_hero_description.yml</code></li>
          <li><code>core.entity_form_display.paragraph.hero_banner.default.yml</code></li>
          <li><code>core.entity_view_display.paragraph.hero_banner.default.yml</code></li>
        </ul>

        <p class="help-text">All these files are stored in your <code>config/sync</code> directory and should be committed to version control.</p>
      </div>
    ';
  }

  /**
   * Get troubleshooting content.
   */
  protected function getTroubleshootingContent() {
    return '
      <div class="guide-section">
        <h4>Common Issues & Solutions</h4>

        <div class="troubleshooting-item">
          <h5>❌ No paragraph types showing in export form</h5>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Ensure the Paragraphs module is enabled: <code>drush pm:list | grep paragraphs</code></li>
            <li>Create paragraph types at: <code>/admin/structure/paragraphs_type</code></li>
            <li>Clear cache: <code>drush cr</code></li>
          </ul>
        </div>

        <div class="troubleshooting-item">
          <h5>❌ No paragraph types available for import</h5>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Verify config sync directory is set in <code>settings.php</code></li>
            <li>Check that paragraph type YAML files exist in <code>config/sync</code></li>
            <li>Export some paragraph types first on your local environment</li>
            <li>Ensure you\'ve pulled the latest code: <code>git pull</code></li>
          </ul>
        </div>

        <div class="troubleshooting-item">
          <h5>❌ Import fails with dependency errors</h5>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Ensure all required modules are enabled on target environment</li>
            <li>Check that all field types used are available (e.g., image, link modules)</li>
            <li>Import paragraph types before content that uses them</li>
            <li>Run <code>drush updb -y</code> to apply any pending updates</li>
          </ul>
        </div>

        <div class="troubleshooting-item">
          <h5>❌ Drush commands not found</h5>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Clear Drush cache: <code>drush cc drush</code></li>
            <li>Clear Drupal cache: <code>drush cr</code></li>
            <li>Verify module is enabled: <code>drush pm:list | grep paragraph_type_manager</code></li>
          </ul>
        </div>

        <div class="troubleshooting-item">
          <h5>❌ Permission denied on admin pages</h5>
          <p><strong>Solution:</strong></p>
          <ul>
            <li>Grant "Export configuration" permission for export operations</li>
            <li>Grant "Import configuration" permission for import operations</li>
            <li>Check at: <code>/admin/people/permissions</code></li>
          </ul>
        </div>

        <h4>Best Practices</h4>
        <ul>
          <li>✅ <strong>Always use version control:</strong> Commit config files to Git</li>
          <li>✅ <strong>Test on staging first:</strong> Never import directly to production without testing</li>
          <li>✅ <strong>Use meaningful machine names:</strong> Avoid renaming after deployment</li>
          <li>✅ <strong>Document your paragraph types:</strong> Add descriptions when creating them</li>
          <li>✅ <strong>Include host fields when needed:</strong> Use <code>--include-host-fields</code> for new sites</li>
          <li>✅ <strong>Regular exports:</strong> Export after any paragraph type changes</li>
          <li>✅ <strong>Check before importing:</strong> Use <code>drush pta</code> to review what\'s available</li>
          <li>✅ <strong>Backup before major imports:</strong> Export current state before importing many changes</li>
        </ul>

        <h4>Performance Tips</h4>
        <ul>
          <li>For 4+ paragraph types, the module automatically uses batch processing</li>
          <li>Import during low-traffic periods for production environments</li>
          <li>Clear cache is automatic but may take a moment for large sites</li>
        </ul>

        <h4>Getting Help</h4>
        <p>If you encounter issues not covered here:</p>
        <ul>
          <li>Check the module logs: <code>/admin/reports/dblog</code> (filter by "paragraph_type_manager")</li>
          <li>Review the README.md file in the module directory</li>
          <li>Contact your development team</li>
        </ul>
      </div>
    ';
  }

}

