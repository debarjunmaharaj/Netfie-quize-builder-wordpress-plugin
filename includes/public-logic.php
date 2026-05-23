<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// 1. Single Quiz Shortcode
add_shortcode( 'netfie_quiz', function( $atts ) {
    $atts = shortcode_atts( array( 'id' => 0 ), $atts );
    $quiz_id = intval( $atts['id'] );
    if ( !$quiz_id ) return "Quiz ID is missing.";

    $settings = get_post_meta( $quiz_id, '_netfie_quiz_settings', true ) ?: array();
    $qids = get_post_meta( $quiz_id, '_netfie_quiz_qids', true ) ?: array();
    if ( empty($qids) ) return "No questions found in this quiz.";

    ob_start();
    $global_settings = get_option( 'netfie_quiz_settings', array() );
    $w = intval($global_settings['img_width'] ?? 200);
    $h = intval($global_settings['img_height'] ?? 200);
    $template = $global_settings['template'] ?? 'vibrant-yellow';
    
    add_action('wp_footer', 'netfie_quiz_footer_assets', 100);
    ?>
    <div class="netfie-quiz-container template-<?php echo esc_attr($template); ?>" data-quiz-id="<?php echo $quiz_id; ?>" data-time="<?php echo intval($settings['time'] ?? 0); ?>">
        <div class="quiz-header">
            <div class="progress-bar-wrap"><div class="progress-bar"></div></div>
            <div class="meta-row">
                <span class="q-counter">Question 1 of <?php echo count($qids); ?></span>
                <?php if(!empty($settings['time'])) echo '<span class="timer">--:--</span>'; ?>
            </div>
        </div>
        
        <div class="quiz-body">
            <?php foreach( $qids as $idx => $qid ) : 
                $q_post = get_post($qid);
                $q_data = get_post_meta($qid, '_netfie_q_data', true);
                $options = $q_data['options'] ?? array();
                if ( ! is_array($options) ) {
                    $options = array_filter(array_map('trim', explode("\n", $options)));
                }
                ?>
                <div class="q-slide <?php echo $idx===0?'active':''; ?>" data-idx="<?php echo $idx; ?>">
                    <div class="q-card-main">
                        <div class="q-floating-icon"><span>?</span></div>
                        <?php if(!empty($q_data['image'])) echo '<div class="q-img"><img src="'.esc_url($q_data['image']).'"></div>'; ?>
                        <h3 class="q-title"><?php echo esc_html($q_post->post_title); ?></h3>
                    </div>
                    
                    <div class="options-list">
                        <?php foreach( $options as $o_idx => $opt ) : ?>
                            <label class="opt-item">
                                <input type="radio" name="q<?php echo $idx; ?>" value="<?php echo $o_idx; ?>">
                                <div class="opt-circle"></div>
                                <span class="opt-text"><?php echo esc_html($opt); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="quiz-footer">
            <button type="button" class="btn-prev" disabled>Previous</button>
            <button type="button" class="btn-next">Next</button>
        </div>

        <div class="quiz-results-overlay" style="display:none;">
            <div class="results-box"></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
});

// 2. Quiz Archive Shortcode
add_shortcode( 'netfie_quiz_archive', function() {
    $quizzes = get_posts( array( 'post_type' => 'netfie_quiz', 'numberposts' => -1 ) );
    if ( empty($quizzes) ) return "No quizzes found.";

    add_action('wp_footer', 'netfie_quiz_footer_assets', 100);

    ob_start();
    ?>
    <div class="netfie-quiz-archive-grid">
        <?php foreach( $quizzes as $quiz ) : ?>
            <div class="quiz-card" data-quiz-id="<?php echo $quiz->ID; ?>">
                <h3><?php echo esc_html($quiz->post_title); ?></h3>
                <a href="#" class="button"><?php _e( 'Take Quiz', 'netfie-quiz-builder' ); ?></a>
            </div>
        <?php endforeach; ?>
    </div>
    <style>
        .netfie-quiz-archive-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap:25px; margin:20px 0; }
        .quiz-card { background:#fff; padding:30px; border-radius:20px; box-shadow:0 10px 30px rgba(0,0,0,0.05); text-align:center; border:2px solid #f1f5f9; transition:0.3s; }
        .quiz-card:hover { transform:translateY(-5px); border-color:#FFB703; box-shadow:0 15px 40px rgba(255, 183, 3, 0.2); }
        .quiz-card h3 { font-family:'Fredoka', sans-serif; color:#1e293b; margin-bottom:20px; font-size:20px; }
        .quiz-card .button { background:#FFB703; color:#fff; padding:10px 25px; border-radius:50px; text-decoration:none; font-weight:700; display:inline-block; font-family:'Fredoka', sans-serif; }
    </style>
    <?php
    return ob_get_clean();
});

// 3. Footer Assets (Modal + CSS + JS)
function netfie_quiz_footer_assets() {
    static $done = false;
    if($done) return; $done = true;
    
    $global_settings = get_option( 'netfie_quiz_settings', array() );
    $w = intval($global_settings['img_width'] ?? 200);
    $h = intval($global_settings['img_height'] ?? 200);
    ?>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    
    <div id="netfie-quiz-modal" class="netfie-quiz-modal">
        <div class="netfie-quiz-modal-content">
            <span class="netfie-close-modal">&times;</span>
            <div id="netfie-modal-body"></div>
        </div>
    </div>

    <?php
    $global_settings = get_option( 'netfie_quiz_settings', array() );
    $cert_logo = $global_settings['cert_logo'] ?? '';
    $cert_seal_text = $global_settings['cert_seal_text'] ?? 'Official Certified Netfie';
    ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Fredoka:wght@400;600;700&family=Outfit:wght@400;600;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap');
    </style>

    <!-- Hidden Certificate Template -->
    <div id="netfie-certificate-wrap" style="position:fixed; top:-9999px; left:-9999px;">
        <div id="netfie-certificate" style="width:842px; height:595px; background:#f3f4f6; padding:30px; position:relative; font-family:'Playfair Display', serif; color:#374151;">
            <!-- Outer Ornate Border -->
            <div style="border:2px solid #374151; height:100%; padding:10px; position:relative;">
                <div style="border:1px solid #374151; height:100%; padding:40px; text-align:center; background:#fff; position:relative;">
                    
                    <!-- Decorative Corners (Simulated) -->
                    <div style="position:absolute; top:10px; left:10px; width:40px; height:40px; border-top:4px solid #374151; border-left:4px solid #374151;"></div>
                    <div style="position:absolute; top:10px; right:10px; width:40px; height:40px; border-top:4px solid #374151; border-right:4px solid #374151;"></div>
                    <div style="position:absolute; bottom:10px; left:10px; width:40px; height:40px; border-bottom:4px solid #374151; border-left:4px solid #374151;"></div>
                    <div style="position:absolute; bottom:10px; right:10px; width:40px; height:40px; border-bottom:4px solid #374151; border-right:4px solid #374151;"></div>

                    <!-- Logo -->
                    <div style="margin-bottom:30px; height:60px; display:flex; align-items:center; justify-content:center;">
                        <?php if($cert_logo) : ?>
                            <img src="<?php echo esc_url($cert_logo); ?>" style="max-height:60px;">
                        <?php else : ?>
                            <div style="font-family:'Fredoka', sans-serif; font-weight:700; font-size:24px; color:#374151;">NETFIE</div>
                        <?php endif; ?>
                    </div>

                    <div style="font-size:48px; font-weight:700; color:#1f2937; margin-bottom:10px; letter-spacing:1px;">Certificate of Achievement</div>
                    <div style="font-family:'Outfit', sans-serif; font-size:14px; text-transform:uppercase; letter-spacing:3px; color:#6b7280; margin-bottom:40px;">The following award is given to</div>
                    
                    <div id="cert-score-display" style="font-size:60px; font-family:'Playfair Display'; font-style:italic; font-weight:400; color:#111827; margin-bottom:10px;">User Performance</div>
                    <div style="width:60%; height:1px; background:#d1d5db; margin:0 auto 30px;"></div>

                    <div style="font-family:'Outfit', sans-serif; font-size:16px; line-height:1.6; color:#4b5563; max-width:500px; margin:0 auto 50px;">
                        Has successfully demonstrated exceptional knowledge and proficiency in the 
                        <strong id="cert-quiz-name-display" style="color:#111827;">Quiz Title</strong> 
                        with a remarkable final score of <span id="cert-score-value">0%</span>.
                    </div>

                    <!-- Footer Signatures -->
                    <div style="display:flex; justify-content:space-around; align-items:flex-end; margin-top:40px;">
                        <div style="text-align:center; width:200px;">
                            <div id="cert-date-display" style="font-size:16px; font-weight:700; border-bottom:1px solid #374151; padding-bottom:5px; margin-bottom:5px;">May 16, 2024</div>
                            <div style="font-family:'Outfit', sans-serif; font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Date Issued</div>
                        </div>
                        
                        <!-- Center Seal (Text Based) -->
                        <div style="position:relative; width:120px; height:120px; display:flex; align-items:center; justify-content:center;">
                            <div style="width:100px; height:100px; border:2px dashed #374151; border-radius:50%; display:flex; align-items:center; justify-content:center; transform:rotate(-10deg); padding:10px;">
                                <span style="font-size:11px; font-weight:700; text-transform:uppercase; text-align:center; line-height:1.2;"><?php echo esc_html($cert_seal_text); ?></span>
                            </div>
                        </div>

                        <div style="text-align:center; width:200px;">
                            <div style="font-size:22px; font-family:'Playfair Display'; font-style:italic; border-bottom:1px solid #374151; padding-bottom:5px; margin-bottom:5px;">Netfie Team</div>
                            <div style="font-family:'Outfit', sans-serif; font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#6b7280;">Authorized Signature</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Fredoka:wght@400;600;700&family=Outfit:wght@400;600;700&display=swap');
        
        /* RESULTS UI */
        .results-box { text-align:center; color:#fff; width:100%; }
        .results-actions { margin-top:30px; display:flex; flex-wrap:wrap; justify-content:center; gap:10px; }
        .btn-share, .btn-download { padding:10px 25px; border-radius:50px; font-weight:700; cursor:pointer; font-size:14px; text-decoration:none; display:inline-flex; align-items:center; gap:8px; border:none; transition:0.2s; box-shadow:0 5px 15px rgba(0,0,0,0.1); }
        .btn-share.fb { background:#1877f2; color:#fff; }
        .btn-share.tw { background:#1da1f2; color:#fff; }
        .btn-share.wa { background:#25d366; color:#fff; }
        .btn-download { background:#fff; color:#FFB703; }
        .btn-share:hover, .btn-download:hover { transform:translateY(-3px); box-shadow:0 8px 20px rgba(0,0,0,0.2); }

        .template-vibrant-yellow { background:#FFB703; color:#fff; border-radius:40px; }
        .template-vibrant-yellow .q-floating-icon span { color:#FFB703; }
        .template-vibrant-yellow .opt-item { background:rgba(255,255,255,0.2); border-color:rgba(255,255,255,0.3); }
        .template-vibrant-yellow .opt-text { color:#fff; }
        .template-vibrant-yellow .opt-circle { background:#fff; }
        .template-vibrant-yellow .opt-item.selected { background:#fff; }
        .template-vibrant-yellow .opt-item.selected .opt-text { color:#FFB703; }
        .template-vibrant-yellow .opt-item.selected .opt-circle { background:#FFB703; }
        .template-vibrant-yellow .btn-next, .template-vibrant-yellow .btn-prev { background:#fff; color:#FFB703; }
        .template-vibrant-yellow .q-title { color:#fff; text-shadow:0 2px 10px rgba(0,0,0,0.1); }

        .template-dark-midnight { background:#0f172a; color:#f1f5f9; border-radius:24px; }
        .template-dark-midnight .q-card-main { background:rgba(255,255,255,0.03); border-color:rgba(255,255,255,0.1); }
        .template-dark-midnight .q-floating-icon { background:#1e293b; box-shadow:0 10px 30px rgba(0,0,0,0.5); }
        .template-dark-midnight .q-floating-icon span { color:#38bdf8; }
        .template-dark-midnight .opt-item { background:#1e293b; border-color:transparent; }
        .template-dark-midnight .opt-text { color:#94a3b8; }
        .template-dark-midnight .opt-item.selected { background:#334155; border-color:#38bdf8; }
        .template-dark-midnight .opt-circle { background:#38bdf8; }
        .template-dark-midnight .btn-next { background:#38bdf8; color:#fff; box-shadow:0 10px 20px rgba(56, 189, 248, 0.2); }

        .template-clean-glass { background:rgba(255,255,255,0.7); backdrop-filter:blur(30px); border:1px solid rgba(255,255,255,0.8); border-radius:32px; color:#1e293b; }
        .template-clean-glass .q-title { color:#1e293b; text-shadow:none; }
        .template-clean-glass .q-floating-icon { background:#4f46e5; box-shadow:0 10px 20px rgba(79, 70, 229, 0.2); }
        .template-clean-glass .q-floating-icon span { color:#fff; }
        .template-clean-glass .opt-item { background:#fff; box-shadow:0 4px 6px rgba(0,0,0,0.02); }
        .template-clean-glass .opt-text { color:#4f46e5; }
        .template-clean-glass .btn-next { background:#4f46e5; color:#fff; }

        .template-royal-purple { background:linear-gradient(135deg, #6b21a8, #4c1d95); color:#fff; border-radius:30px; }
        .template-royal-purple .q-floating-icon { background:#fff; }
        .template-royal-purple .q-floating-icon span { color:#6b21a8; }
        .template-royal-purple .opt-item { background:rgba(255,255,255,0.1); border-color:rgba(255,255,255,0.1); }
        .template-royal-purple .opt-text { color:#fff; }
        .template-royal-purple .opt-item.selected { background:rgba(255,255,255,0.2); border-color:#fff; }
        .template-royal-purple .opt-circle { background:#fff; }
        .template-royal-purple .btn-next { background:#fff; color:#6b21a8; }

        .template-eco-green { background:#10b981; color:#fff; border-radius:40px; }
        .template-eco-green .q-floating-icon { background:#ecfdf5; }
        .template-eco-green .q-floating-icon span { color:#059669; }
        .template-eco-green .opt-item { background:#fff; }
        .template-eco-green .opt-text { color:#065f46; }
        .template-eco-green .opt-circle { background:#10b981; }
        .template-eco-green .btn-next { background:#064e3b; color:#fff; }

        .netfie-quiz-container { max-width:600px; margin:40px auto; padding:40px 30px; font-family:'Fredoka', sans-serif; position:relative; overflow:hidden; box-shadow:0 25px 60px rgba(0,0,0,0.1); }
        .quiz-header { margin-bottom:40px; position:relative; z-index:2; }
        .progress-bar-wrap { height:10px; background:rgba(255,255,255,0.2); border-radius:20px; overflow:hidden; }
        .progress-bar { height:100%; background:#fff; width:0; transition:width 0.5s ease; }
        
        .q-slide { display:none; text-align:center; position:relative; z-index:2; animation: popIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .q-slide.active { display:block; }
        @keyframes popIn { from { opacity:0; transform:scale(0.95); } to { opacity:1; transform:scale(1); } }
        
        .q-card-main { border-radius:30px; padding:60px 30px 40px; margin-top:40px; position:relative; border:2px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.1); }
        .q-floating-icon { position:absolute; top:-35px; left:50%; transform:translateX(-50%); width:70px; height:70px; background:#fff; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 10px 25px rgba(0,0,0,0.1); }
        .q-floating-icon span { font-size:40px; font-weight:700; }
        
        .q-title { font-size:24px; margin:0; line-height:1.4; font-weight:600; }
        .q-img { margin-bottom:20px; display:flex; justify-content:center; }
        .q-img img { width:<?php echo $w; ?>px; height:<?php echo $h; ?>px; object-fit:cover; border-radius:20px; border:5px solid #fff; box-shadow:0 10px 30px rgba(0,0,0,0.1); }
        
        .options-list { display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-top:30px; }
        .opt-item { border-radius:50px; padding:15px 20px; display:flex; align-items:center; gap:12px; cursor:pointer; transition:all 0.25s; border:3px solid transparent; box-shadow:0 4px 12px rgba(0,0,0,0.05); }
        .opt-item:hover { transform:translateY(-3px); box-shadow:0 10px 25px rgba(0,0,0,0.1); }
        .opt-circle { width:24px; height:24px; border-radius:50%; flex-shrink:0; position:relative; border:2px solid rgba(0,0,0,0.05); }
        .opt-item.selected .opt-circle::after { content:""; position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); width:10px; height:10px; background:#fff; border-radius:50%; }
        .opt-text { font-size:16px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .opt-item input { display:none; }
        
        .quiz-footer { margin-top:40px; display:flex; justify-content:center; gap:20px; position:relative; z-index:2; }
        .quiz-footer button { border:none; padding:15px 40px; border-radius:50px; font-weight:700; font-size:18px; cursor:pointer; transition:0.2s; box-shadow:0 10px 20px rgba(0,0,0,0.1); }
        .quiz-footer button:hover { transform:scale(1.05); }
        .quiz-footer button:disabled { opacity:0.3; cursor:not-allowed; }
        
        .quiz-results-overlay { position:absolute; top:0; left:0; width:100%; height:100%; z-index:100; display:none; align-items:center; justify-content:center; padding:40px; backdrop-filter:blur(10px); }
        .results-box h2 { font-size:60px; margin:0; }
        
        @media (max-width: 480px) { .options-list { grid-template-columns: 1fr; } }

        .netfie-quiz-modal { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; display:none; align-items:center; justify-content:center; overflow-y:auto; padding:20px; backdrop-filter:blur(5px); }
        .netfie-quiz-modal-content { position:relative; width:100%; max-width:550px; margin:auto; }
        .netfie-quiz-modal-content .netfie-quiz-container { margin:0; box-shadow:none; }
        .netfie-close-modal { position:absolute; top:-45px; right:0; color:#fff; font-size:40px; cursor:pointer; font-weight:bold; line-height:1; }
    </style>
    <script>
        jQuery(document).ready(function($) {
            $(document).on('click', '.netfie-quiz-archive-grid .button', function(e) {
                e.preventDefault();
                var quizId = $(this).closest('.quiz-card').data('quiz-id');
                var $modal = $('#netfie-quiz-modal');
                var $body = $('#netfie-modal-body');
                $body.html('<div style="color:#fff; text-align:center; font-size:24px; padding:50px;">Loading Quiz...</div>');
                $modal.css('display', 'flex').fadeIn();
                $.post('<?php echo admin_url("admin-ajax.php"); ?>', {
                    action: 'netfie_get_quiz_content',
                    quiz_id: quizId
                }, function(res) {
                    $body.html(res);
                    initQuizPlayer($body.find('.netfie-quiz-container'));
                });
            });

            $('.netfie-close-modal').on('click', function() {
                $('#netfie-quiz-modal').fadeOut();
            });

            $('.netfie-quiz-container').each(function() {
                initQuizPlayer($(this));
            });

            function initQuizPlayer($player) {
                var $slides = $player.find('.q-slide');
                var current = 0;
                var total = $slides.length;
                $player.on('change', '.opt-item input', function() {
                    $(this).closest('.options-list').find('.opt-item').removeClass('selected');
                    $(this).closest('.opt-item').addClass('selected');
                });
                $player.find('.btn-next').on('click', function() {
                    if (current < total - 1) { current++; updateUI(); } else { submitQuiz(); }
                });
                $player.find('.btn-prev').on('click', function() {
                    if (current > 0) { current--; updateUI(); }
                });
                function updateUI() {
                    $slides.removeClass('active').eq(current).addClass('active');
                    $player.find('.progress-bar').css('width', ((current+1)/total)*100 + '%');
                    $player.find('.q-counter').text('Question ' + (current+1) + ' of ' + total);
                    $player.find('.btn-prev').prop('disabled', current === 0);
                    $player.find('.btn-next').text(current === total - 1 ? 'Finish' : 'Next');
                }
                var timeLimit = parseInt($player.data('time'));
                if(timeLimit > 0) {
                    var sec = timeLimit * 60;
                    var timer = setInterval(function() {
                        sec--;
                        if(sec <= 0) { clearInterval(timer); submitQuiz(); }
                        var m = Math.floor(sec/60), s = sec%60;
                        $player.find('.timer').text(m + ":" + (s<10?"0":"") + s);
                    }, 1000);
                }

                function submitQuiz() {
                    var answers = {};
                    $slides.each(function(i) {
                        answers[i] = $(this).find('input:checked').val();
                    });

                    $.post('<?php echo admin_url("admin-ajax.php"); ?>', {
                        action: 'netfie_grade_quiz',
                        quiz_id: $player.data('quiz-id'),
                        answers: answers
                    }, function(res) {
                        if(res.success) {
                            var scoreText = res.data.score + '/' + res.data.total;
                            var perc = Math.round((res.data.score/res.data.total)*100);
                            
                            var actions = '<div class="results-actions">';
                            actions += '<a href="#" class="btn-share fb" data-network="fb">Facebook</a>';
                            actions += '<a href="#" class="btn-share tw" data-network="tw">Twitter</a>';
                            actions += '<a href="#" class="btn-share wa" data-network="wa">WhatsApp</a>';
                            actions += '<button class="btn-download">Download PNG</button>';
                            actions += '</div>';

                            $player.find('.results-box').html(res.data.html + actions);
                            $player.find('.quiz-results-overlay').css('display','flex').fadeIn();

                            if(perc === 100) {
                                confetti({ particleCount: 150, spread: 70, origin: { y: 0.6 } });
                            }
                        }
                    });
                }

                $player.on('click', '.btn-share', function(e) {
                    e.preventDefault();
                    var net = $(this).data('network');
                    var url = window.location.href;
                    var text = "I just scored on this quiz! Check it out:";
                    var shareUrl = "";
                    if(net === 'fb') shareUrl = "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(url);
                    if(net === 'tw') shareUrl = "https://twitter.com/intent/tweet?text=" + encodeURIComponent(text) + "&url=" + encodeURIComponent(url);
                    if(net === 'wa') shareUrl = "https://api.whatsapp.com/send?text=" + encodeURIComponent(text + " " + url);
                    window.open(shareUrl, '_blank', 'width=600,height=400');
                });

                $player.on('click', '.btn-download', function() {
                    var quizName = $player.closest('.netfie-quiz-container').find('.q-title:first').text() || "Quiz";
                    var score = $player.find('h2').text() || "100%";
                    var date = new Date().toLocaleDateString();

                    $('#cert-quiz-name-display').text(quizName);
                    $('#cert-score-value').text(score);
                    $('#cert-score-display').text(score);
                    $('#cert-date-display').text(date);

                    var $cert = $('#netfie-certificate');
                    html2canvas($cert[0], { scale: 2 }).then(canvas => {
                        var link = document.createElement('a');
                        link.download = 'certificate.png';
                        link.href = canvas.toDataURL();
                        link.click();
                    });
                });
            }
        });
    </script>
<?php
}
