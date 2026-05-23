<?php
/**
 * Plugin Name:       Netfie Quiz Builder
 * Description:       Consolidated Quiz Builder: Create Questions first, then build Quizzes.
 * Version:           1.1.0
 * Author:            Netfie
 * Text Domain:       netfie-quiz-builder
 */

if ( ! defined( 'WPINC' ) ) die;

define( 'NETFIE_QB_PATH', plugin_dir_path( __FILE__ ) );
define( 'NETFIE_QB_URL', plugin_dir_url( __FILE__ ) );

require_once NETFIE_QB_PATH . 'includes/admin-logic.php';
require_once NETFIE_QB_PATH . 'includes/public-logic.php';
require_once NETFIE_QB_PATH . 'includes/ajax-logic.php';

// 1. Register CPTs
add_action( 'init', function() {
    // Questions CPT
    register_post_type( 'netfie_question', array(
        'labels'      => array( 'name' => 'Netfie Questions', 'singular_name' => 'Question', 'add_new' => 'Add Question' ),
        'public'      => false,
        'show_ui'     => true,
        'menu_icon'   => 'dashicons-editor-help',
        'supports'    => array( 'title' ),
        'show_in_menu' => 'netfie-quiz-main'
    ));

    // Quiz CPT
    register_post_type( 'netfie_quiz', array(
        'labels'      => array( 'name' => 'Netfie Quizzes', 'singular_name' => 'Quiz', 'add_new' => 'Add Quiz' ),
        'public'      => true,
        'show_ui'     => true,
        'menu_icon'   => 'dashicons-welcome-learn-more',
        'supports'    => array( 'title' ),
        'show_in_menu' => 'netfie-quiz-main'
    ));
});

// 2. Admin Menus
add_action( 'admin_menu', function() {
    add_menu_page( 
        'Netfie Quiz', 
        'Netfie Quiz', 
        'manage_options', 
        'netfie-quiz-main', 
        'netfie_render_admin_dashboard', 
        'dashicons-welcome-learn-more', 
        25 
    );

    add_submenu_page(
        'netfie-quiz-main',
        'Quiz Settings',
        'Settings',
        'manage_options',
        'netfie-quiz-settings',
        'netfie_render_settings_page'
    );

    add_submenu_page(
        'netfie-quiz-main',
        'Quiz Analytics',
        'Analytics',
        'manage_options',
        'netfie-quiz-analytics',
        'netfie_render_analytics_page'
    );
});

function netfie_render_analytics_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'netfie_quiz_submissions';
    $results = $wpdb->get_results( "SELECT * FROM $table_name ORDER BY time DESC LIMIT 100" );
    ?>
    <div class="wrap">
        <h1>Quiz Analytics</h1>
        <p>Recent quiz attempts and scores.</p>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Quiz ID</th>
                    <th>Score</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if($results) : foreach($results as $row) : ?>
                    <tr>
                        <td><?php echo $row->time; ?></td>
                        <td><?php echo $row->quiz_id; ?></td>
                        <td><?php echo $row->score; ?> / <?php echo $row->total; ?> (<?php echo round(($row->score/$row->total)*100); ?>%)</td>
                        <td><?php echo $row->ip; ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4">No submissions yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function netfie_render_admin_dashboard() {
    ?>
    <div class="wrap">
        <h1>Netfie Quiz Builder</h1>
        <div class="welcome-panel">
            <div class="welcome-panel-content">
                <h2>Welcome to Netfie Quiz Builder!</h2>
                <p class="about-description">Manage your questions and build interactive quizzes effortlessly.</p>
                <div class="welcome-panel-column-container">
                    <div class="welcome-panel-column">
                        <h3>Get Started</h3>
                        <a class="button button-primary button-hero" href="<?php echo admin_url('post-new.php?post_type=netfie_question'); ?>">Add New Question</a>
                    </div>
                    <div class="welcome-panel-column">
                        <h3>Next Steps</h3>
                        <ul>
                            <li><a href="<?php echo admin_url('edit.php?post_type=netfie_quiz'); ?>" class="welcome-icon dashicons-list-view">Manage Quizzes</a></li>
                            <li><a href="<?php echo admin_url('admin.php?page=netfie-quiz-settings'); ?>" class="welcome-icon dashicons-admin-settings">Global Settings</a></li>
                            <li><a href="<?php echo admin_url('admin.php?page=netfie-quiz-analytics'); ?>" class="welcome-icon dashicons-chart-bar">View Analytics</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// 3. Activation
register_activation_hook( __FILE__, function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'netfie_quiz_submissions';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        time datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        quiz_id mediumint(9) NOT NULL,
        score mediumint(9) NOT NULL,
        total mediumint(9) NOT NULL,
        ip varchar(100) DEFAULT '' NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
    flush_rewrite_rules();
});
