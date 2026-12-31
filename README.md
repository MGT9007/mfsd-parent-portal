# MFSD Parent Portal Plugin

A WordPress plugin that provides parents with a dashboard to view their linked student's progress in the High Performance Pathway foundation course.

## Installation

1. Upload the `mfsd-parent-portal` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Create a new page and add the shortcode `[mfsd_parent_portal]`
4. Assign this page to parent users (via menu or direct link)

## Requirements

- WordPress 5.0+
- PHP 7.4+
- The following MFSD plugins must be active:
  - Word Association plugin (with `wp_mfsd_word_associations` table)
  - Junk Jobs plugin (with `wp_mfsd_ai_junk_jobs_results` table)
  - Personality Test plugin (with `wp_mfsd_ptest_answers` and `wp_mfsd_ptest_results` tables)
  - Weekly RAG plugin (with `wp_mfsd_rag_answers` table)
- Parent-Student linking table (`wp_mfsd_parent_student_links`)

## Features

### Current Features

- **Student Overview**: Shows linked student name, year group, school, and avatar
- **Progress Tracking**: Overall completion percentage displayed as progress ring
- **Word Association**: Shows completion status and AI insights
- **Junk Jobs**: Shows progress through workflow stages and career analysis
- **Personality Test (MBTI)**: Displays MBTI type, DISC scores with visual bars, and Steve Says summary
- **Weekly RAG**: Shows total score and R/A/G breakdown

### Extensibility

Weeks and activities come from Course Manager's Task Order, so the course can be any length. New activity types need a status method and a results renderer (below).

## Architecture

```
mfsd-parent-portal/
├── mfsd-parent-portal.php          # Main plugin file
├── includes/
│   ├── class-parent-portal-data.php    # Database queries & data layer
│   └── class-parent-portal-renderer.php # HTML output
├── assets/
│   ├── css/
│   │   └── parent-portal.css       # Styling
│   └── js/
│       └── parent-portal.js        # Interactivity
└── README.md
```

## Adding New Activities

### 1. Register the activity

Activities come from Course Manager's Task Order: add the task there (week, order, active). The Portal shows it in its week automatically. For its own name, icon, description and link, add an entry keyed by the task slug to `get_metadata()` in `class-parent-portal-data.php`; without one it shows the Task Order's display name and a 📋 icon.

### 2. Create the status method

Add a method following the naming convention `get_{activity_key}_status`:

```php
private function get_super_strengths_status($student_id, $week_num = 1) {
    // Query your activity's table
    // Return array with: status, progress, progress_text, and any result data
}
```

### 3. Add the results renderer

In `class-parent-portal-renderer.php`, add a case in `render_activity_results()`:

```php
case 'super_strengths':
    $this->render_super_strengths_results($activity);
    break;
```

Then create the render method:

```php
private function render_super_strengths_results($activity) {
    // Output HTML for the results
}
```

## Adding New Weeks

Add the week's tasks in Course Manager → Task Order and set the course length there. No code change is needed.

Week titles come from Course Manager → Task Order (one title per week); a week without a title shows as "Week N". The number of weeks shown is the course length set in Course Manager.

## User Meta Fields

The plugin expects these user meta fields for students:
- `year_group` - Student's school year
- `school` - School name

## Shortcode

```
[mfsd_parent_portal]
```

No parameters required. The shortcode automatically:
1. Checks user is logged in
2. Queries linked students for the current user
3. Displays progress for all linked students

## Styling Customization

CSS variables can be overridden in your theme:

```css
.mfsd-pp {
    --pp-primary: #your-color;
    --pp-success: #your-color;
    --pp-warning: #your-color;
    /* See parent-portal.css for all variables */
}
```

## Support

For issues or feature requests, contact the MFSD development team.
