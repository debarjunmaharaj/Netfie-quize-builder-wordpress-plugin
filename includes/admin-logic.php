<?php
/**
 * Admin Logic: Metaboxes, UI, and Saving
 */

add_action( 'add_meta_boxes', function() {
    // Question Metaboxes
    add_meta_box( 'netfie_q_data', 'Question Data', 'netfie_render_question_metabox', 'netfie_question', 'normal', 'high' );
    
    // Quiz Metaboxes
    add_meta_box( 'netfie_quiz_shortcode', 'Quiz Shortcode', 'netfie_render_quiz_shortcode', 'netfie_quiz', 'normal', 'high' );
    add_meta_box( 'netfie_quiz_questions', 'Select Questions', 'netfie_render_quiz_questions', 'netfie_quiz', 'normal', 'high' );
    add_meta_box( 'netfie_quiz_settings', 'Quiz Settings', 'netfie_render_quiz_settings', 'netfie_quiz', 'normal', 'low' );
});

// --- RENDER FUNCTIONS ---

// 2. Settings Page Rendering
function netfie_render_settings_page() {
    ?>
    <div class="wrap">
        <h1>Netfie Quiz Builder Settings</h1>
        <div class="netfie-settings-layout" style="display:flex; gap:30px; margin-top:20px;">
            <div class="main-settings" style="flex:2; background:#fff; padding:25px; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05);">
                <h3>Features & Options</h3>
                <p>Global settings for all your quizzes.</p>
                <hr>
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'netfie_quiz_general' );
                    $options = get_option( 'netfie_quiz_settings', array() );
                    ?>
                    <div class="setting-row" style="margin-bottom:15px;">
                        <label style="font-weight:bold;">
                            <input type="checkbox" name="netfie_quiz_settings[load_fonts]" value="1" <?php checked($options['load_fonts'] ?? 1); ?>>
                            Load Inter Google Font
                        </label>
                    </div>
                    <div class="setting-row" style="margin-bottom:15px; display:flex; gap:20px;">
                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Image Width (px)</label>
                            <input type="number" name="netfie_quiz_settings[img_width]" value="<?php echo esc_attr($options['img_width'] ?? 200); ?>" style="width:100px;">
                        </div>
                        <div>
                            <label style="font-weight:bold; display:block; margin-bottom:5px;">Image Height (px)</label>
                            <input type="number" name="netfie_quiz_settings[img_height]" value="<?php echo esc_attr($options['img_height'] ?? 200); ?>" style="width:100px;">
                        </div>
                    </div>
                    <div class="setting-row" style="margin-bottom:15px;">
                        <label style="font-weight:bold; display:block; margin-bottom:5px;">Certificate Logo</label>
                        <input type="text" name="netfie_quiz_settings[cert_logo]" id="cert_logo_url" value="<?php echo esc_url($options['cert_logo'] ?? ''); ?>" style="width:70%;">
                        <button type="button" class="button netfie-upload-cert-img" data-target="#cert_logo_url">Upload Logo</button>
                    </div>
                    <div class="setting-row" style="margin-bottom:15px;">
                        <label style="font-weight:bold; display:block; margin-bottom:5px;">Official Seal Text</label>
                        <input type="text" name="netfie_quiz_settings[cert_seal_text]" value="<?php echo esc_attr($options['cert_seal_text'] ?? 'Official Certified Netfie'); ?>" style="width:100%;" placeholder="e.g. Official Certified Netfie">
                        <p class="description">This text will appear inside the circular seal on the certificate.</p>
                    </div>
                    <div class="setting-row" style="margin-bottom:15px;">
                        <label style="font-weight:bold; display:block; margin-bottom:5px;">Design Template</label>
                        <select name="netfie_quiz_settings[template]" style="width:100%;">
                            <option value="vibrant-yellow" <?php selected($options['template'] ?? '', 'vibrant-yellow'); ?>>Vibrant Yellow (Default)</option>
                            <option value="dark-midnight" <?php selected($options['template'] ?? '', 'dark-midnight'); ?>>Dark Midnight</option>
                            <option value="clean-glass" <?php selected($options['template'] ?? '', 'clean-glass'); ?>>Clean Glass</option>
                            <option value="royal-purple" <?php selected($options['template'] ?? '', 'royal-purple'); ?>>Royal Purple (Luxury)</option>
                            <option value="eco-green" <?php selected($options['template'] ?? '', 'eco-green'); ?>>Eco Green (Fresh)</option>
                        </select>
                    </div>
                    <?php submit_button(); ?>
                </form>
            </div>
            <div class="sidebar-guide" style="flex:1; background:#f1f5f9; padding:20px; border-radius:12px;">
                <h3>Shortcode Guide</h3>
                <div class="shortcode-item" style="background:#fff; padding:15px; border-radius:8px; margin-bottom:15px; border:1px solid #e2e8f0;">
                    <code style="display:block; margin-bottom:5px; font-weight:bold;">[netfie_quiz id="123"]</code>
                    <small style="color:#64748b;">Displays a specific quiz by ID.</small>
                </div>
                <div class="shortcode-item" style="background:#fff; padding:15px; border-radius:8px; margin-bottom:15px; border:1px solid #e2e8f0;">
                    <code style="display:block; margin-bottom:5px; font-weight:bold;">[netfie_quiz_archive]</code>
                    <small style="color:#64748b;">Displays a beautiful grid of all quizzes.</small>
                </div>
                <div style="background:#fff; padding:15px; border-radius:8px; border:1px solid #e2e8f0;">
                    <p style="font-size:13px; color:#475569;">Created questions can be managed in the <strong>Netfie Questions</strong> menu and added to any quiz in the <strong>Netfie Quizzes</strong> section.</p>
                </div>
            </div>
        </div>
    </div>
    <?php
}

add_action( 'admin_init', function() {
    register_setting( 'netfie_quiz_general', 'netfie_quiz_settings' );
});

function netfie_render_question_metabox( $post ) {
    $data = get_post_meta( $post->ID, '_netfie_q_data', true ) ?: array();
    wp_nonce_field( 'netfie_save_q', 'netfie_q_nonce' );
    ?>
    <div class="netfie-admin-card">
        <div class="field-row">
            <div class="field-group">
                <label>Question Type</label>
                <select name="netfie_q[type]" class="q-type-select">
                    <option value="mcq" <?php selected($data['type'] ?? '', 'mcq'); ?>>Multiple Choice</option>
                    <option value="tf" <?php selected($data['type'] ?? '', 'tf'); ?>>True / False</option>
                </select>
            </div>
            <div class="field-group">
                <label>Points</label>
                <input type="number" name="netfie_q[points]" value="<?php echo esc_attr($data['points'] ?? 1); ?>" min="1">
            </div>
        </div>

        <div class="field-group">
            <label>Question Image</label>
            <div class="netfie-media-uploader">
                <input type="hidden" name="netfie_q[image]" value="<?php echo esc_attr($data['image'] ?? ''); ?>" class="media-input">
                <div class="media-preview"><?php if(!empty($data['image'])) echo '<img src="'.esc_url($data['image']).'">'; ?></div>
                <button type="button" class="button select-media">Select Media</button>
                <button type="button" class="button remove-media" style="<?php echo empty($data['image'])?'display:none':''; ?>">Remove</button>
            </div>
        </div>

        <div class="field-group options-repeater-wrap">
            <label>Question Options</label>
            <div id="netfie-options-list">
                <?php 
                $options = isset($data['options']) ? (is_array($data['options']) ? $data['options'] : explode("\n", $data['options'])) : array('', '');
                $correct = $data['correct'] ?? 0;
                foreach($options as $o_idx => $opt) : ?>
                    <div class="option-item">
                        <input type="radio" name="netfie_q[correct]" value="<?php echo $o_idx; ?>" <?php checked($correct, $o_idx); ?>>
                        <input type="text" name="netfie_q[options][]" value="<?php echo esc_attr($opt); ?>" placeholder="Option text...">
                        <span class="remove-opt dashicons dashicons-no-alt"></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="button add-opt-btn" style="margin-top:10px;">+ Add New Option</button>
        </div>

        <div class="field-group">
            <label>Explanation</label>
            <textarea name="netfie_q[explanation]" rows="2" style="width:100%; border-radius:8px; border-color:#e2e8f0;"><?php echo esc_textarea($data['explanation'] ?? ''); ?></textarea>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($) {
        $('.add-opt-btn').on('click', function() {
            var count = $('#netfie-options-list .option-item').length;
            var html = '<div class="option-item">' +
                       '<input type="radio" name="netfie_q[correct]" value="'+count+'">' +
                       '<input type="text" name="netfie_q[options][]" value="" placeholder="Option text...">' +
                       '<span class="remove-opt dashicons dashicons-no-alt"></span>' +
                       '</div>';
            $('#netfie-options-list').append(html);
        });
        $(document).on('click', '.remove-opt', function() {
            if($('#netfie-options-list .option-item').length > 1) {
                $(this).closest('.option-item').remove();
                reindexOptions();
            }
        });
        function reindexOptions() {
            $('#netfie-options-list .option-item').each(function(i) {
                $(this).find('input[type="radio"]').val(i);
            });
        }
    });
    </script>
    <?php
}

function netfie_render_quiz_questions( $post ) {
    $selected = get_post_meta( $post->ID, '_netfie_quiz_qids', true ) ?: array();
    $questions = get_posts( array( 'post_type' => 'netfie_question', 'numberposts' => -1 ) );
    ?>
    <div class="netfie-admin-card">
        <p>Select the questions you want to include in this quiz:</p>
        <div class="questions-selector-list" style="max-height:300px; overflow-y:auto; border:1px solid #ddd; padding:10px; border-radius:8px; background:#fff;">
            <?php foreach( $questions as $q ) : ?>
                <label style="display:block; padding:8px; border-bottom:1px solid #eee; cursor:pointer;">
                    <input type="checkbox" name="netfie_quiz_qids[]" value="<?php echo $q->ID; ?>" <?php checked(in_array($q->ID, $selected)); ?>>
                    <?php echo esc_html($q->post_title); ?>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

function netfie_render_quiz_shortcode( $post ) {
    if($post->post_status === 'auto-draft') { echo "Save quiz to see shortcode."; return; }
    $code = '[netfie_quiz id="'.$post->ID.'"]';
    echo '<input type="text" value="'.esc_attr($code).'" readonly class="netfie-copy-code" style="width:100%; text-align:center; font-weight:bold; padding:12px; border:2px dashed #6366f1; border-radius:8px; color:#4f46e5;">';
}

function netfie_render_quiz_settings( $post ) {
    $settings = get_post_meta( $post->ID, '_netfie_quiz_settings', true ) ?: array();
    ?>
    <div class="netfie-admin-card">
        <div class="field-row">
            <div class="field-group">
                <label>Time Limit (minutes)</label>
                <input type="number" name="quiz_settings[time]" value="<?php echo esc_attr($settings['time'] ?? 0); ?>" min="0">
            </div>
            <div class="field-group">
                <label>Randomize Questions</label>
                <input type="checkbox" name="quiz_settings[rand]" value="1" <?php checked($settings['rand'] ?? 0); ?>>
            </div>
        </div>
    </div>
    <?php
}

// --- SAVE LOGIC ---

add_action( 'save_post', function( $post_id ) {
    if ( isset($_POST['netfie_q_nonce']) && wp_verify_nonce($_POST['netfie_q_nonce'], 'netfie_save_q') ) {
        update_post_meta( $post_id, '_netfie_q_data', $_POST['netfie_q'] );
    }
    if ( isset($_POST['netfie_quiz_qids']) ) {
        update_post_meta( $post_id, '_netfie_quiz_qids', $_POST['netfie_quiz_qids'] );
    }
    if ( isset($_POST['quiz_settings']) ) {
        update_post_meta( $post_id, '_netfie_quiz_settings', $_POST['quiz_settings'] );
    }
});

// --- ASSETS ---

add_action( 'admin_enqueue_scripts', function() {
    wp_enqueue_media();
    wp_add_inline_style( 'common', '
        .netfie-admin-card { background:#f8fafc; padding:20px; border-radius:12px; }
        .field-group { margin-bottom:15px; }
        .field-group label { display:block; font-weight:bold; margin-bottom:5px; color:#475569; }
        .field-row { display:flex; gap:20px; }
        .field-row > div { flex:1; }
        .media-preview img { max-width:150px; border-radius:8px; margin-bottom:10px; display:block; box-shadow:0 2px 4px rgba(0,0,0,0.1); }
        .netfie-copy-code:focus { border-color:#4f46e5; outline:none; }
        .option-item { display:flex; align-items:center; gap:10px; margin-bottom:10px; background:#fff; padding:10px; border-radius:8px; border:1px solid #e2e8f0; }
        .option-item input[type="text"] { flex:1; border:none; background:transparent; font-weight:500; }
        .option-item input[type="text"]:focus { outline:none; }
        .remove-opt { color:#94a3b8; cursor:pointer; }
        .remove-opt:hover { color:#ef4444; }
    ');
    wp_add_inline_script( 'common', '
        jQuery(document).on("click", ".select-media", function(e) {
            e.preventDefault();
            var btn = jQuery(this);
            var frame = wp.media({ title: "Select Image", multiple: false });
            frame.on("select", function() {
                var attachment = frame.state().get("selection").first().toJSON();
                btn.parent().find(".media-input").val(attachment.url);
                btn.parent().find(".media-preview").html("<img src=\""+attachment.url+"\">");
                btn.parent().find(".remove-media").show();
            });
            frame.open();
        });
        jQuery(document).on("click", ".remove-media", function() {
            jQuery(this).parent().find(".media-input").val("");
            jQuery(this).parent().find(".media-preview").empty();
            jQuery(this).hide();
        });
        jQuery(document).on("click", ".netfie-upload-cert-img", function(e) {
            e.preventDefault();
            var btn = jQuery(this);
            var input = jQuery(btn.data("target"));
            var frame = wp.media({ title: "Select Image", multiple: false });
            frame.on("select", function() {
                var attachment = frame.state().get("selection").first().toJSON();
                input.val(attachment.url);
            });
            frame.open();
        });
    ');
});
