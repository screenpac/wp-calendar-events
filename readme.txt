=== WP Calendar Events ===
Contributors: yourname
Tags: calendar, events, shortcode, schedule, date
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple calendar events plugin that allows users to enter events with customizable date displays and show them anywhere via shortcode.

== Description ==

WP Calendar Events provides an easy way to manage and display calendar events on your WordPress site.

**Features:**

* Simple admin interface to add, edit, and delete events
* Date picker for selecting event dates
* Auto-generated enhanced date field (editable for custom formatting)
* Multiple display formats via shortcode
* Filter events by date range
* Responsive design for all formats

**Event Fields:**

* **Actual Date** - The real date of the event (date picker)
* **Date Enhanced** - Auto-copied from actual date, but fully editable for custom text (e.g., "New Year's Day 2025")
* **Description** - Event description text

== Installation ==

1. Upload the `wp-calendar-events` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Calendar Events' in the admin menu to start adding events
4. Use the `[calendar_events]` shortcode on any page or post

== Shortcode Usage ==

Basic usage:
`[calendar_events]`

With parameters:
`[calendar_events days="60" format="table" order="ASC"]`

**Available Parameters:**

| Parameter | Default | Description |
|-----------|---------|-------------|
| days | 30 | Number of days from today to display events |
| format | list | Display format: list, table, cards, compact, timeline |
| date_format | F j, Y | PHP date format for actual_date |
| show_enhanced | true | Whether to show the date_enhanced field |
| order | ASC | Sort order: ASC (oldest first) or DESC (newest first) |
| past_days | 0 | Include events from X days in the past |
| limit | 0 | Maximum number of events to show (0 = unlimited) |
| no_events_msg | No upcoming events. | Message when no events are found |

== Display Formats ==

**List** (default)
Clean vertical list with date highlighting and left border accent.

`[calendar_events format="list"]`

**Table**
Traditional table layout with headers, alternating row colors, and hover effects.

`[calendar_events format="table"]`

**Cards**
Modern card grid layout with date badges. Responsive and includes hover animations.

`[calendar_events format="cards"]`

**Compact**
Minimal single-line format, ideal for sidebars or limited space.

`[calendar_events format="compact"]`

**Timeline**
Vertical timeline with markers. Shows visual indicators for past events and highlights today's events.

`[calendar_events format="timeline"]`

== Examples ==

Show next 7 days of events as cards:
`[calendar_events days="7" format="cards"]`

Show events in table format for the next 90 days:
`[calendar_events days="90" format="table"]`

Show timeline including past week and next month:
`[calendar_events format="timeline" past_days="7" days="30"]`

Show only the next 5 upcoming events:
`[calendar_events limit="5" format="compact"]`

Show events newest first:
`[calendar_events order="DESC"]`

Custom date format (e.g., "12/25/2025"):
`[calendar_events date_format="m/d/Y"]`

Hide the enhanced date field:
`[calendar_events show_enhanced="false"]`

Custom no-events message:
`[calendar_events no_events_msg="Check back soon for upcoming events!"]`

== Frequently Asked Questions ==

= Who can add/edit events? =

Any user with the `edit_posts` capability (typically Authors, Editors, and Administrators).

= Can I use multiple shortcodes on the same page? =

Yes, you can use as many shortcodes as needed, each with different parameters.

= How do I customize the styling? =

You can override the CSS in your theme's stylesheet. All elements use classes prefixed with `wpce-` for easy targeting.

= What date formats can I use? =

The `date_format` parameter accepts any valid PHP date format string. Common examples:
* `F j, Y` - January 15, 2025
* `m/d/Y` - 01/15/2025
* `d M Y` - 15 Jan 2025
* `l, F j` - Wednesday, January 15

= Is the plugin translatable? =

Yes, the plugin uses WordPress localization functions and is translation-ready.

== Screenshots ==

1. Admin interface for managing events
2. List format display
3. Cards format display
4. Timeline format display
5. Table format display

== Changelog ==

= 1.0.0 =
* Initial release
* Admin interface for event management
* Five display formats: list, table, cards, compact, timeline
* Date picker with auto-copy to enhanced date field
* Shortcode with multiple parameters
* Responsive CSS for all formats

== Upgrade Notice ==

= 1.0.0 =
Initial release of WP Calendar Events.
