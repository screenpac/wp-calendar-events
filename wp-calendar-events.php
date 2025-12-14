<?php
/**
 * Plugin Name: WP Calendar Events
 * Plugin URI: https://example.com/wp-calendar-events
 * Description: A simple calendar events plugin with admin entry and shortcode display
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: wp-calendar-events
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WPCE_VERSION', '1.0.0');
define('WPCE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPCE_PLUGIN_URL', plugin_dir_url(__FILE__));

class WP_Calendar_Events {

    private static $instance = null;
    private $table_name;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'calendar_events';

        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('wp_ajax_wpce_save_event', array($this, 'ajax_save_event'));
        add_action('wp_ajax_wpce_delete_event', array($this, 'ajax_delete_event'));
        add_action('wp_ajax_wpce_get_events', array($this, 'ajax_get_events'));

        add_shortcode('calendar_events', array($this, 'render_shortcode'));

        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function init() {
        // Initialize plugin
    }

    public function activate() {
        $this->create_table();
    }

    public function deactivate() {
        // Cleanup if needed
    }

    private function create_table() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            actual_date date NOT NULL,
            date_enhanced varchar(255) NOT NULL,
            description text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY actual_date (actual_date)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Calendar Events', 'wp-calendar-events'),
            __('Calendar Events', 'wp-calendar-events'),
            'edit_posts',
            'wp-calendar-events',
            array($this, 'render_admin_page'),
            'dashicons-calendar-alt',
            30
        );
    }

    public function enqueue_admin_scripts($hook) {
        if ('toplevel_page_wp-calendar-events' !== $hook) {
            return;
        }

        wp_enqueue_style('jquery-ui-datepicker-style', 'https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css');
        wp_enqueue_style('wpce-admin-style', WPCE_PLUGIN_URL . 'css/admin.css', array(), WPCE_VERSION);

        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_script('wpce-admin-script', WPCE_PLUGIN_URL . 'js/admin.js', array('jquery', 'jquery-ui-datepicker'), WPCE_VERSION, true);

        wp_localize_script('wpce-admin-script', 'wpce_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpce_nonce')
        ));
    }

    public function enqueue_frontend_scripts() {
        wp_enqueue_style('wpce-frontend-style', WPCE_PLUGIN_URL . 'css/frontend.css', array(), WPCE_VERSION);
    }

    public function render_admin_page() {
        if (!current_user_can('edit_posts')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }
        ?>
        <div class="wrap">
            <h1><?php _e('Calendar Events Manager', 'wp-calendar-events'); ?></h1>

            <div class="wpce-admin-container">
                <div class="wpce-form-section">
                    <h2><?php _e('Add New Event', 'wp-calendar-events'); ?></h2>
                    <form id="wpce-event-form">
                        <table class="form-table">
                            <tr>
                                <th><label for="actual_date"><?php _e('Actual Date', 'wp-calendar-events'); ?></label></th>
                                <td>
                                    <input type="text" id="actual_date" name="actual_date" class="regular-text wpce-datepicker" required>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="date_enhanced"><?php _e('Date Enhanced', 'wp-calendar-events'); ?></label></th>
                                <td>
                                    <input type="text" id="date_enhanced" name="date_enhanced" class="regular-text" required>
                                    <p class="description"><?php _e('Auto-filled from Actual Date, but you can edit it.', 'wp-calendar-events'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="description"><?php _e('Description', 'wp-calendar-events'); ?></label></th>
                                <td>
                                    <textarea id="description" name="description" class="large-text" rows="3" required></textarea>
                                </td>
                            </tr>
                        </table>
                        <input type="hidden" id="event_id" name="event_id" value="">
                        <p class="submit">
                            <button type="submit" class="button button-primary"><?php _e('Save Event', 'wp-calendar-events'); ?></button>
                            <button type="button" id="wpce-cancel-edit" class="button" style="display:none;"><?php _e('Cancel', 'wp-calendar-events'); ?></button>
                        </p>
                    </form>
                </div>

                <div class="wpce-list-section">
                    <h2><?php _e('Existing Events', 'wp-calendar-events'); ?></h2>
                    <div id="wpce-events-list">
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Actual Date', 'wp-calendar-events'); ?></th>
                                    <th><?php _e('Date Enhanced', 'wp-calendar-events'); ?></th>
                                    <th><?php _e('Description', 'wp-calendar-events'); ?></th>
                                    <th><?php _e('Actions', 'wp-calendar-events'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="wpce-events-tbody">
                                <!-- Events loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="wpce-shortcode-section">
                    <h2><?php _e('Shortcode Usage', 'wp-calendar-events'); ?></h2>
                    <p><?php _e('Use the following shortcode to display events on any page:', 'wp-calendar-events'); ?></p>
                    <code>[calendar_events]</code>

                    <h3><?php _e('Available Parameters', 'wp-calendar-events'); ?></h3>
                    <table class="widefat">
                        <thead>
                            <tr>
                                <th><?php _e('Parameter', 'wp-calendar-events'); ?></th>
                                <th><?php _e('Default', 'wp-calendar-events'); ?></th>
                                <th><?php _e('Description', 'wp-calendar-events'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>days</code></td>
                                <td>30</td>
                                <td><?php _e('Number of days from today to display events', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>format</code></td>
                                <td>list</td>
                                <td><?php _e('Display format: list, table, cards, compact, timeline', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>date_format</code></td>
                                <td>F j, Y</td>
                                <td><?php _e('PHP date format for actual_date display', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>show_enhanced</code></td>
                                <td>true</td>
                                <td><?php _e('Show the date_enhanced field', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>order</code></td>
                                <td>ASC</td>
                                <td><?php _e('Sort order: ASC or DESC', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>past_days</code></td>
                                <td>0</td>
                                <td><?php _e('Include events from X days in the past', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>limit</code></td>
                                <td>0</td>
                                <td><?php _e('Maximum number of events (0 = unlimited)', 'wp-calendar-events'); ?></td>
                            </tr>
                            <tr>
                                <td><code>no_events_msg</code></td>
                                <td>No upcoming events.</td>
                                <td><?php _e('Message when no events found', 'wp-calendar-events'); ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <h3><?php _e('Examples', 'wp-calendar-events'); ?></h3>
                    <p><code>[calendar_events days="60" format="table"]</code> - <?php _e('Show events for next 60 days in table format', 'wp-calendar-events'); ?></p>
                    <p><code>[calendar_events days="7" format="cards" order="DESC"]</code> - <?php _e('Show next 7 days as cards, newest first', 'wp-calendar-events'); ?></p>
                    <p><code>[calendar_events format="timeline" past_days="7" days="30"]</code> - <?php _e('Timeline showing past week and next 30 days', 'wp-calendar-events'); ?></p>
                    <p><code>[calendar_events format="compact" limit="5"]</code> - <?php _e('Compact list of next 5 events', 'wp-calendar-events'); ?></p>
                </div>
            </div>
        </div>
        <?php
    }

    public function ajax_save_event() {
        check_ajax_referer('wpce_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        global $wpdb;

        $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
        $actual_date = sanitize_text_field($_POST['actual_date']);
        $date_enhanced = sanitize_text_field($_POST['date_enhanced']);
        $description = sanitize_textarea_field($_POST['description']);

        // Validate date format
        $date_obj = DateTime::createFromFormat('Y-m-d', $actual_date);
        if (!$date_obj) {
            // Try alternate format
            $date_obj = DateTime::createFromFormat('m/d/Y', $actual_date);
            if ($date_obj) {
                $actual_date = $date_obj->format('Y-m-d');
            } else {
                wp_send_json_error(array('message' => 'Invalid date format'));
            }
        }

        $data = array(
            'actual_date' => $actual_date,
            'date_enhanced' => $date_enhanced,
            'description' => $description
        );

        if ($event_id > 0) {
            $result = $wpdb->update($this->table_name, $data, array('id' => $event_id));
            $message = 'Event updated successfully';
        } else {
            $result = $wpdb->insert($this->table_name, $data);
            $event_id = $wpdb->insert_id;
            $message = 'Event created successfully';
        }

        if ($result !== false) {
            wp_send_json_success(array('message' => $message, 'event_id' => $event_id));
        } else {
            wp_send_json_error(array('message' => 'Database error: ' . $wpdb->last_error));
        }
    }

    public function ajax_delete_event() {
        check_ajax_referer('wpce_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        global $wpdb;

        $event_id = intval($_POST['event_id']);

        $result = $wpdb->delete($this->table_name, array('id' => $event_id));

        if ($result) {
            wp_send_json_success(array('message' => 'Event deleted successfully'));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete event'));
        }
    }

    public function ajax_get_events() {
        check_ajax_referer('wpce_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }

        global $wpdb;

        $events = $wpdb->get_results(
            "SELECT * FROM {$this->table_name} ORDER BY actual_date ASC",
            ARRAY_A
        );

        wp_send_json_success(array('events' => $events));
    }

    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'days' => 30,
            'format' => 'list',
            'date_format' => 'F j, Y',
            'show_enhanced' => 'true',
            'order' => 'ASC',
            'past_days' => 0,
            'limit' => 0,
            'no_events_msg' => 'No upcoming events.'
        ), $atts, 'calendar_events');

        global $wpdb;

        $days = intval($atts['days']);
        $past_days = intval($atts['past_days']);
        $limit = intval($atts['limit']);
        $order = strtoupper($atts['order']) === 'DESC' ? 'DESC' : 'ASC';
        $show_enhanced = filter_var($atts['show_enhanced'], FILTER_VALIDATE_BOOLEAN);

        $today = current_time('Y-m-d');
        $start_date = date('Y-m-d', strtotime("-{$past_days} days", strtotime($today)));
        $end_date = date('Y-m-d', strtotime("+{$days} days", strtotime($today)));

        $limit_sql = $limit > 0 ? "LIMIT {$limit}" : "";

        $events = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_name}
             WHERE actual_date >= %s AND actual_date <= %s
             ORDER BY actual_date {$order} {$limit_sql}",
            $start_date,
            $end_date
        ));

        if (empty($events)) {
            return '<div class="wpce-no-events">' . esc_html($atts['no_events_msg']) . '</div>';
        }

        $output = '';

        switch ($atts['format']) {
            case 'table':
                $output = $this->render_table_format($events, $atts, $show_enhanced);
                break;
            case 'cards':
                $output = $this->render_cards_format($events, $atts, $show_enhanced);
                break;
            case 'compact':
                $output = $this->render_compact_format($events, $atts, $show_enhanced);
                break;
            case 'timeline':
                $output = $this->render_timeline_format($events, $atts, $show_enhanced);
                break;
            case 'list':
            default:
                $output = $this->render_list_format($events, $atts, $show_enhanced);
                break;
        }

        return $output;
    }

    private function render_list_format($events, $atts, $show_enhanced) {
        $output = '<div class="wpce-events wpce-list-format">';
        $output .= '<ul class="wpce-events-list">';

        foreach ($events as $event) {
            $formatted_date = date_i18n($atts['date_format'], strtotime($event->actual_date));
            $output .= '<li class="wpce-event-item">';
            $output .= '<span class="wpce-event-date">' . esc_html($formatted_date) . '</span>';
            if ($show_enhanced && $event->date_enhanced !== $formatted_date) {
                $output .= '<span class="wpce-event-date-enhanced">(' . esc_html($event->date_enhanced) . ')</span>';
            }
            $output .= '<span class="wpce-event-description">' . esc_html($event->description) . '</span>';
            $output .= '</li>';
        }

        $output .= '</ul></div>';
        return $output;
    }

    private function render_table_format($events, $atts, $show_enhanced) {
        $output = '<div class="wpce-events wpce-table-format">';
        $output .= '<table class="wpce-events-table">';
        $output .= '<thead><tr>';
        $output .= '<th>' . __('Date', 'wp-calendar-events') . '</th>';
        if ($show_enhanced) {
            $output .= '<th>' . __('Date Enhanced', 'wp-calendar-events') . '</th>';
        }
        $output .= '<th>' . __('Description', 'wp-calendar-events') . '</th>';
        $output .= '</tr></thead><tbody>';

        foreach ($events as $event) {
            $formatted_date = date_i18n($atts['date_format'], strtotime($event->actual_date));
            $output .= '<tr class="wpce-event-row">';
            $output .= '<td class="wpce-event-date">' . esc_html($formatted_date) . '</td>';
            if ($show_enhanced) {
                $output .= '<td class="wpce-event-date-enhanced">' . esc_html($event->date_enhanced) . '</td>';
            }
            $output .= '<td class="wpce-event-description">' . esc_html($event->description) . '</td>';
            $output .= '</tr>';
        }

        $output .= '</tbody></table></div>';
        return $output;
    }

    private function render_cards_format($events, $atts, $show_enhanced) {
        $output = '<div class="wpce-events wpce-cards-format">';

        foreach ($events as $event) {
            $formatted_date = date_i18n($atts['date_format'], strtotime($event->actual_date));
            $day = date_i18n('d', strtotime($event->actual_date));
            $month = date_i18n('M', strtotime($event->actual_date));

            $output .= '<div class="wpce-event-card">';
            $output .= '<div class="wpce-card-date-badge">';
            $output .= '<span class="wpce-card-day">' . $day . '</span>';
            $output .= '<span class="wpce-card-month">' . $month . '</span>';
            $output .= '</div>';
            $output .= '<div class="wpce-card-content">';
            if ($show_enhanced) {
                $output .= '<div class="wpce-card-date-enhanced">' . esc_html($event->date_enhanced) . '</div>';
            }
            $output .= '<div class="wpce-card-description">' . esc_html($event->description) . '</div>';
            $output .= '</div></div>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_compact_format($events, $atts, $show_enhanced) {
        $output = '<div class="wpce-events wpce-compact-format">';

        foreach ($events as $event) {
            $formatted_date = date_i18n('M j', strtotime($event->actual_date));
            $output .= '<div class="wpce-compact-item">';
            $output .= '<strong>' . esc_html($formatted_date) . '</strong>';
            if ($show_enhanced && $event->date_enhanced) {
                $output .= ' <em>(' . esc_html($event->date_enhanced) . ')</em>';
            }
            $output .= ' - ' . esc_html($event->description);
            $output .= '</div>';
        }

        $output .= '</div>';
        return $output;
    }

    private function render_timeline_format($events, $atts, $show_enhanced) {
        $output = '<div class="wpce-events wpce-timeline-format">';
        $today = current_time('Y-m-d');

        foreach ($events as $event) {
            $formatted_date = date_i18n($atts['date_format'], strtotime($event->actual_date));
            $is_past = $event->actual_date < $today;
            $is_today = $event->actual_date === $today;

            $class = 'wpce-timeline-item';
            if ($is_past) $class .= ' wpce-past';
            if ($is_today) $class .= ' wpce-today';

            $output .= '<div class="' . $class . '">';
            $output .= '<div class="wpce-timeline-marker"></div>';
            $output .= '<div class="wpce-timeline-content">';
            $output .= '<div class="wpce-timeline-date">' . esc_html($formatted_date) . '</div>';
            if ($show_enhanced) {
                $output .= '<div class="wpce-timeline-enhanced">' . esc_html($event->date_enhanced) . '</div>';
            }
            $output .= '<div class="wpce-timeline-description">' . esc_html($event->description) . '</div>';
            $output .= '</div></div>';
        }

        $output .= '</div>';
        return $output;
    }
}

// Initialize the plugin
WP_Calendar_Events::get_instance();
