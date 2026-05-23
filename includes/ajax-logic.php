<?php
/**
 * AJAX Logic: Grading and Results
 */

add_action( 'wp_ajax_netfie_grade_quiz', 'netfie_handle_grading' );
add_action( 'wp_ajax_nopriv_netfie_grade_quiz', 'netfie_handle_grading' );

function netfie_handle_grading() {
    $quiz_id = intval($_POST['quiz_id']);
    $answers = $_POST['answers'] ?? array();
    $qids = get_post_meta($quiz_id, '_netfie_quiz_qids', true) ?: array();
    
    $score = 0;
    $total = 0;
    $review_html = '';

    foreach( $qids as $idx => $qid ) {
        $q_data = get_post_meta($qid, '_netfie_q_data', true);
        $correct = $q_data['correct'] ?? '0';
        $user_ans = $answers[$idx] ?? null;
        $pts = intval($q_data['points'] ?? 1);
        $total += $pts;

        $is_correct = (trim($user_ans) === trim($correct));
        if($is_correct) $score += $pts;

        $review_html .= '<div style="text-align:left; padding:10px; border-bottom:1px solid #eee;">';
        $review_html .= '<strong>Q: ' . get_the_title($qid) . '</strong><br>';
        $review_html .= $is_correct ? '<span style="color:green">✓ Correct</span>' : '<span style="color:red">✗ Incorrect</span>';
        if(!$is_correct && !empty($q_data['explanation'])) {
            $review_html .= '<br><small>Exp: ' . esc_html($q_data['explanation']) . '</small>';
        }
        $review_html .= '</div>';
    }

    $percent = round(($score/$total)*100);

    ob_start();
    ?>
    <div class="summary" style="padding:40px;">
        <div style="background:#fff; border-radius:50%; width:120px; height:120px; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; box-shadow:0 10px 20px rgba(0,0,0,0.1);">
            <h2 style="font-size:36px; margin:0; color:#FFB703; font-family:\'Fredoka\', sans-serif;"><?php echo $percent; ?>%</h2>
        </div>
        <p style="font-size:22px; font-weight:700; margin-bottom:30px;">You scored <?php echo $score; ?> / <?php echo $total; ?></p>
        <button type="button" class="retake-btn" onclick="window.location.reload();" style="background:#fff; color:#FFB703; border:none; padding:15px 40px; border-radius:50px; font-weight:700; font-size:18px; cursor:pointer; box-shadow:0 10px 20px rgba(0,0,0,0.1);">Retake Quiz</button>
        <div class="review-list" style="margin-top:40px; text-align:left; max-height:300px; overflow-y:auto; padding-right:10px;">
            <?php echo $review_html; ?>
        </div>
    </div>
    <?php
    $html = ob_get_clean();

    // Log Analytics
    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'netfie_quiz_submissions',
        array(
            'quiz_id' => $quiz_id,
            'score'   => $score,
            'total'   => $total,
            'ip'      => $_SERVER['REMOTE_ADDR']
        )
    );

    wp_send_json_success( array( 'html' => $html ) );
}

add_action( 'wp_ajax_netfie_get_quiz_content', 'netfie_handle_get_quiz' );
add_action( 'wp_ajax_nopriv_netfie_get_quiz', 'netfie_handle_get_quiz' );

function netfie_handle_get_quiz() {
    $quiz_id = intval($_POST['quiz_id']);
    echo do_shortcode('[netfie_quiz id="'.$quiz_id.'"]');
    die();
}
