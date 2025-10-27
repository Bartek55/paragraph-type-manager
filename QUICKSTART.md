# Quick Start Guide

Get up and running with Paragraph Type Manager in 5 minutes!

## Step 1: Enable the Module (1 minute)

```bash
cd /path/to/your/drupal
drush en paragraph_type_manager -y
drush cr
```

## Step 2: Visit the Guide Page (1 minute)

Open your Drupal admin panel and navigate to:

**Configuration → Development → Paragraph Type Manager**

You'll see an interactive guide with:
- ✅ Complete instructions for both Admin UI and Drush
- ✅ Live examples and code snippets
- ✅ Workflow recommendations
- ✅ Troubleshooting tips

## Step 3: Create a Test Paragraph Type (2 minutes)

1. Go to **Structure → Paragraphs types** (`/admin/structure/paragraphs_type`)
2. Click "Add paragraph type"
3. Create a simple test type:
   - **Label**: Test Banner
   - **Machine name**: test_banner
4. Add a field:
   - Click "Manage fields"
   - Add a text field called "Banner Title"
5. Save

## Step 4: Export Your First Paragraph Type (30 seconds)

### Option A: Using Admin UI
1. Go to **Configuration → Development → Paragraph Type Manager**
2. Click "Export Paragraph Types"
3. Check "Test Banner"
4. Click "Export Selected Types"
5. ✅ Done! Config files are in `config/sync/`

### Option B: Using Drush
```bash
drush paragraph-type:export test_banner
# or export all:
drush pte all
```

## Step 5: Verify the Export (30 seconds)

```bash
# List the exported files
ls config/sync/paragraphs.paragraphs_type.test_banner.yml
ls config/sync/field.field.paragraph.test_banner.*.yml

# Or check in Drush
drush paragraph-type:available
```

## 🎉 Success!

You've successfully:
- ✅ Enabled the module
- ✅ Created a paragraph type
- ✅ Exported it to config sync
- ✅ Verified the export

## Next Steps

### Commit to Version Control
```bash
git add config/sync
git commit -m "Add test_banner paragraph type"
git push
```

### Import on Another Environment
```bash
# On your dev/staging/production server
git pull
drush paragraph-type:import test_banner
# or import all:
drush pti all
```

### Clean Up (Optional)
If this was just a test, remove the test paragraph type:
```bash
# Delete via UI at /admin/structure/paragraphs_type
# Or via Drush:
drush config:delete paragraphs.paragraphs_type.test_banner
```

## Common Commands Cheat Sheet

```bash
# List all paragraph types
drush ptl

# Export all paragraph types
drush pte all

# Export specific types
drush pte hero_banner,call_to_action

# Show what's available to import
drush pta

# Import all available types
drush pti all

# Import specific types
drush pti hero_banner
```

## Need More Help?

Visit the **Guide Page** in your admin area for:
- Detailed workflow examples
- Admin UI step-by-step instructions
- Complete Drush command reference
- Troubleshooting tips

**Path**: Configuration → Development → Paragraph Type Manager

Or read:
- [README.md](README.md) - Complete documentation
- [INSTALL.md](INSTALL.md) - Installation details
- [CHANGELOG.md](CHANGELOG.md) - What's new

---

**You're ready to go! 🚀**

