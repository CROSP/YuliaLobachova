# Sync Commands Documentation

This document describes the enhanced sync commands for pricelist and photos synchronization in the Ricca Sposa WordPress system.

## Overview

The system now includes two main sync commands:
1. **Price List Sync** - Synchronizes dress data from Google Sheets
2. **Photos Sync** - Synchronizes photos from Google Drive

Both commands support dry-run mode, batch processing, and comprehensive error handling.

## Commands

### 1. Price List Sync Command

**Command:** `wp ricca price_list_sync`

Synchronizes dress data from Google Sheets to WordPress posts.

#### Basic Usage
```bash
# Sync all collections (default behavior)
wp ricca price_list_sync

# Sync specific collection by ID
wp ricca price_list_sync --collection=123

# Sync specific collection by slug
wp ricca price_list_sync --collection=summer-2024

# Sync specific collection by name
wp ricca price_list_sync --collection="Summer 2024"
```

#### Advanced Options
```bash
# Dry run (test without making changes)
wp ricca price_list_sync --collection=123 --dry-run

# Custom column mapping
wp ricca price_list_sync --collection=123 --column-map-json='{"name":0,"model":1,"price_usd":3}'

# Custom start row
wp ricca price_list_sync --collection=123 --start-row=3

# Batch processing
wp ricca price_list_sync --collection=123 --batch-size=25

# Force update existing items
wp ricca price_list_sync --collection=123 --force-update
```

#### Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `--collection` | string | 'all' | Collection ID, slug, or name to sync |
| `--dry-run` | flag | false | Test mode - shows what would be done |
| `--start-row` | integer | 2 | Starting row in the spreadsheet |
| `--column-map-json` | string | '' | Custom column mapping as JSON |
| `--batch-size` | integer | 50 | Number of items to process per batch |
| `--force-update` | flag | false | Force update existing items |

#### Column Mapping

Default column mapping:
```json
{
  "name": 0,
  "model": 1,
  "photo": 2,
  "price_usd": 3,
  "accessories_price_usd": 4,
  "price_eur": 5,
  "accessories_price_euro": 6,
  "price_gbp": 7,
  "accessories_price_gbp": 8,
  "price_cad": 9,
  "accessories_price_cad": 10,
  "description": 11,
  "fabric": 12,
  "color": 13,
  "silhouette": 14
}
```

### 2. Photos Sync Command

**Command:** `wp ricca photos_sync`

Synchronizes photos from Google Drive to WordPress dress posts.

#### Basic Usage
```bash
# Sync photos from Google Drive directory
wp ricca photos_sync DIRECTORY_ID

# Sync photos for specific collection
wp ricca photos_sync DIRECTORY_ID COLLECTION_ID

# Dry run
wp ricca photos_sync DIRECTORY_ID --dry-run
```

#### Advanced Options
```bash
# Skip existing photos
wp ricca photos_sync DIRECTORY_ID --skip-update-existing

# Custom resize settings
wp ricca photos_sync DIRECTORY_ID --resize-threshold-mb=5 --max-width=3000

# Batch processing
wp ricca photos_sync DIRECTORY_ID --batch-size=5

# Photos only (skip other processing)
wp ricca photos_sync DIRECTORY_ID --photos-only
```

#### Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `DIRECTORY_ID` | string | required | Google Drive directory ID |
| `COLLECTION_ID` | string | optional | Collection ID, slug, or name |
| `--dry-run` | flag | false | Test mode - shows what would be done |
| `--photos-only` | flag | false | Only process photos, skip other data |
| `--skip-update-existing` | flag | false | Skip folders that already have photos |
| `--resize-threshold-mb` | float | 7 | Resize images larger than this size (MB) |
| `--max-width` | integer | 4000 | Maximum width for resized images |
| `--batch-size` | integer | 10 | Number of folders to process per batch |

## Error Handling

Both commands include comprehensive error handling:

- **Validation**: Checks for required parameters and valid inputs
- **Google API Errors**: Handles authentication and API rate limits
- **File Processing**: Manages image download and processing errors
- **Database Errors**: Handles WordPress database issues
- **Batch Processing**: Continues processing even if individual items fail

## Logging and Progress Tracking

### Progress Indicators
- Batch processing with progress counters
- Real-time status updates
- Detailed error reporting
- Summary statistics

### Log Levels
- **Success**: Green messages for successful operations
- **Warning**: Yellow messages for non-critical issues
- **Error**: Red messages for critical failures
- **Info**: Blue messages for general information

## Best Practices

### 1. Always Test First
```bash
# Test with dry run first
wp ricca price_list_sync --collection=123 --dry-run
wp ricca photos_sync DIRECTORY_ID --dry-run
```

### 2. Use Batch Processing for Large Datasets
```bash
# Process large collections in smaller batches
wp ricca price_list_sync --collection=123 --batch-size=25
wp ricca photos_sync DIRECTORY_ID --batch-size=5
```

### 3. Monitor Progress
- Watch for error messages
- Check summary statistics
- Verify results in WordPress admin

### 4. Handle Errors Gracefully
- Commands continue processing even if individual items fail
- Check the summary for error counts
- Re-run failed items individually if needed

## Troubleshooting

### Common Issues

1. **Google API Authentication**
   - Ensure credentials file exists and is valid
   - Check Google API quotas and limits

2. **Memory Issues**
   - Reduce batch size for large datasets
   - Monitor server memory usage

3. **File Processing Errors**
   - Check file permissions in /tmp directory
   - Ensure image processing libraries are installed

4. **Database Errors**
   - Check WordPress database connectivity
   - Verify custom fields exist

### Debug Mode
```bash
# Enable WordPress debug logging
wp config set WP_DEBUG true
wp config set WP_DEBUG_LOG true

# Run commands with verbose output
wp ricca price_list_sync --collection=123 --dry-run
```

## Examples

### Complete Sync Workflow
```bash
# 1. Test price list sync
wp ricca price_list_sync --collection=123 --dry-run

# 2. Run actual price list sync
wp ricca price_list_sync --collection=123

# 3. Test photos sync
wp ricca photos_sync DIRECTORY_ID --dry-run

# 4. Run actual photos sync
wp ricca photos_sync DIRECTORY_ID
```

### Custom Column Mapping
```bash
# Custom mapping for different spreadsheet format
wp ricca price_list_sync --collection=123 --column-map-json='{
  "name": 0,
  "model": 1,
  "price_usd": 2,
  "description": 3
}'
```

### Batch Processing Large Dataset
```bash
# Process 1000+ items in small batches
wp ricca price_list_sync --collection=123 --batch-size=20
wp ricca photos_sync DIRECTORY_ID --batch-size=3
```

## Support

For issues or questions:
1. Check the command output for specific error messages
2. Review WordPress debug logs
3. Test with dry-run mode first
4. Contact system administrator for Google API issues

