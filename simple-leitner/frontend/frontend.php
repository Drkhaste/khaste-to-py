<?php

if (!defined('ABSPATH')) exit;

class Simple_Leitner_Frontend {

    private $table_name;

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'sl_user_progress';

        add_shortcode('simple_leitner', array($this, 'render_frontend'));
        add_action('wp_ajax_sl_record_progress', array($this, 'handle_ajax_progress'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Enqueue Scripts and Styles
     */
    public function enqueue_assets() {
        // Enqueue Vazirmatn font from CDN
        wp_enqueue_style('vazirmatn-font', 'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css');

        // Enqueue the plugin's stylesheet
        wp_enqueue_style('sl-style', SL_PLUGIN_URL . 'assets/css/style.css', array('vazirmatn-font'), '1.1');

        wp_enqueue_script('sl-main-js', SL_PLUGIN_URL . 'assets/js/main.js', array('jquery'), '1.1', true);
    }

    /**
     * Frontend Shortcode Logic
     */
    public function render_frontend($atts) {
        if (!is_user_logged_in()) {
            return '<p>لطفا برای مشاهده جعبه‌های لایتنر خود <a href="' . wp_login_url(get_permalink()) . '">وارد شوید</a>.</p>';
        }

        // Handle specific views
        if (isset($_GET['sl_box']) && isset($_GET['sl_mode'])) {
            return $this->render_study_mode(intval($_GET['sl_box']), sanitize_text_field($_GET['sl_mode']));
        }

        return $this->render_dashboard();
    }

    private function render_dashboard() {
        $boxes = get_posts(array('post_type' => 'sl_box', 'numberposts' => -1, 'post_status' => 'publish'));
        $user_id = get_current_user_id();

        $html = '<div class="sl-container">';
        $html .= '<h2>جعبه‌های یادگیری من</h2><div class="sl-box-grid">';

        foreach ($boxes as $box) {
            $counts = $this->get_card_counts($user_id, $box->ID);
            $total = $counts['learn'] + $counts['24h'] + $counts['3d'];

            $learn_p = $total > 0 ? ($counts['learn'] / $total) * 100 : 0;
            $h24_p = $total > 0 ? ($counts['24h'] / $total) * 100 : 0;
            $d3_p = $total > 0 ? ($counts['3d'] / $total) * 100 : 0;

            $html .= '<div class="sl-box-card">';
            $html .= '<div class="sl-box-title">' . esc_html($box->post_title) . '</div>';

            // Progress Bar
            $html .= '<div class="sl-progress-bar">';
            $html .= '<div class="sl-progress-learn" style="width: ' . $learn_p . '%;"></div>';
            $html .= '<div class="sl-progress-24h" style="width: ' . $h24_p . '%;"></div>';
            $html .= '<div class="sl-progress-3d" style="width: ' . $d3_p . '%;"></div>';
            $html .= '</div>';


            // Build links
            $base_url = add_query_arg('sl_box', $box->ID, get_permalink());

            $link_learn = add_query_arg('sl_mode', 'learn', $base_url);
            $link_24    = add_query_arg('sl_mode', '24h', $base_url);
            $link_3d    = add_query_arg('sl_mode', '3d', $base_url);

            $html .= '<a href="'.$link_learn.'" class="sl-btn sl-btn-learn">۱. در حال یادگیری / مرور (' . $counts['learn'] . ')</a>';
            $html .= '<a href="'.$link_24.'" class="sl-btn sl-btn-24">۲. مرور ۲۴ ساعت آینده (' . $counts['24h'] . ')</a>';
            $html .= '<a href="'.$link_3d.'" class="sl-btn sl-btn-3d">۳. مرور ۳ روز آینده (' . $counts['3d'] . ')</a>';

            $html .= '</div>';
        }

        $html .= '</div></div>';
        return $html;
    }

    private function get_card_counts($user_id, $box_id) {
        global $wpdb;

        $counts = array(
            'learn' => 0,
            '24h' => 0,
            '3d' => 0,
        );

        $all_box_cards = get_posts(array(
            'post_type' => 'flashcard',
            'numberposts' => -1,
            'meta_key' => '_sl_assigned_box',
            'meta_value' => $box_id,
            'fields' => 'ids',
        ));

        if (empty($all_box_cards)) {
            return $counts;
        }

        $card_ids_str = implode(',', $all_box_cards);

        $progress = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT card_id, next_review FROM $this->table_name WHERE user_id = %d AND card_id IN ($card_ids_str)",
                $user_id
            ), OBJECT_K
        );

        $current_time = current_time('mysql');
        $time_24h = date('Y-m-d H:i:s', strtotime('+1 day', strtotime($current_time)));
        $time_3d = date('Y-m-d H:i:s', strtotime('+3 days', strtotime($current_time)));

        foreach ($all_box_cards as $card_id) {
            if (!isset($progress[$card_id]) || $progress[$card_id]->next_review <= $current_time) {
                $counts['learn']++;
            } elseif ($progress[$card_id]->next_review <= $time_24h) {
                $counts['24h']++;
            } else {
                $counts['3d']++;
            }
        }

        return $counts;
    }

    private function render_study_mode($box_id, $mode) {
        $user_id = get_current_user_id();
        $cards = $this->get_cards_for_mode($user_id, $box_id, $mode);

        $box_title = get_the_title($box_id);
        $mode_titles = array(
            'learn' => 'در حال یادگیری',
            '24h' => 'دسته ۲۴ ساعت بعد',
            '3d' => 'دسته ۳ روز بعد'
        );

        ob_start();

        if (empty($cards)) {
            // Handle no cards found
        } else {
            wp_localize_script('sl-main-js', 'sl_data', array(
                'cards' => $cards,
                'ajax_url' => admin_url('admin-ajax.php'),
                'box_id' => $box_id
            ));
        }
        ?>
        <div class="sl-container" id="sl-study-app">
            <a href="<?php echo get_permalink(); ?>" class="sl-back-link">← بازگشت به لیست جعبه‌ها</a>
            <h3><?php echo esc_html($box_title); ?> - <small><?php echo $mode_titles[$mode]; ?></small></h3>

            <?php if (empty($cards)): ?>
                <div class="sl-no-cards">
                    <p>کارتی در این دسته موجود نیست یا مطالعه این دسته تمام شده است!</p>
                </div>
            <?php else: ?>

                <div id="sl-card-display" class="sl-flashcard">
                    <!-- Dynamic Content -->
                    <div id="sl-front" class="sl-card-content"></div>

                    <button id="sl-btn-show-ans" class="sl-btn sl-btn-show" onclick="slShowAnswer()">مشاهده پاسخ</button>

                    <div id="sl-back" class="sl-answer-section">
                        <div id="sl-back-content" class="sl-card-content"></div>

                        <div class="sl-action-btns">
                            <!-- Value 1: Fail, 2: Doubt, 3: Pass -->
                            <button class="sl-btn sl-btn-fail" onclick="slSubmitResult(1)">۱. بلد نبودم</button>
                            <button class="sl-btn sl-btn-doubt" onclick="slSubmitResult(2)">۲. با شک بلد بودم</button>
                            <button class="sl-btn sl-btn-pass" onclick="slSubmitResult(3)">۳. مسلط بودم</button>
                        </div>
                    </div>
                </div>

                <div style="text-align:center; margin-top:10px; color:#777;">
                    تعداد کارت در این جلسه: <span id="sl-counter">0</span> / <?php echo count($cards); ?>
                </div>

            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Helper: Get Cards Logic
     */
    private function get_cards_for_mode($user_id, $box_id, $mode) {
        global $wpdb;

        // Get ALL cards for this box from Posts table first
        $all_box_cards = get_posts(array(
            'post_type' => 'flashcard',
            'numberposts' => -1,
            'meta_key' => '_sl_assigned_box',
            'meta_value' => $box_id
        ));

        if (empty($all_box_cards)) return array();

        $cards_data = array();
        $card_ids = wp_list_pluck($all_box_cards, 'ID');
        $card_ids_str = implode(',', $card_ids);

        // Fetch user progress for these cards
        $progress = $wpdb->get_results(
            $wpdb->prepare("SELECT card_id, next_review FROM $this->table_name WHERE user_id = %d AND box_id = %d", $user_id, $box_id)
        , OBJECT_K); // Index by card_id

        $current_time = current_time('mysql');

        foreach ($all_box_cards as $p) {
            $cid = $p->ID;
            $meta = isset($progress[$cid]) ? $progress[$cid] : null;
            $next_review = $meta ? $meta->next_review : null;

            $include = false;

            // --- Logic defined by User ---
            if ($mode == 'learn') {
                // Includes: New cards (no meta) OR Due cards (next_review <= Now)
                if (!$meta || $next_review <= $current_time) {
                    $include = true;
                }
            }
            elseif ($mode == '24h') {
                if ($next_review && $next_review > $current_time) {
                    $target = date('Y-m-d H:i:s', strtotime($current_time . ' + 1 day + 1 hour'));
                    if ($next_review <= $target) {
                        $include = true;
                    }
                }
            }
            elseif ($mode == '3d') {
                if ($next_review) {
                     $target = date('Y-m-d H:i:s', strtotime($current_time . ' + 1 day + 2 hours'));
                     if ($next_review > $target) {
                         $include = true;
                     }
                }
            }

            if ($include) {
                $cards_data[] = array(
                    'id' => $cid,
                    'front' => wpautop(get_post_meta($cid, '_mcp_question', true)),
                    'back'  => wpautop(get_post_meta($cid, '_mcp_answer', true)),
                );
            }
        }

        return $cards_data;
    }

    /**
     * AJAX Progress Handler
     */
    public function handle_ajax_progress() {
        if (!is_user_logged_in()) wp_send_json_error();

        global $wpdb;
        $user_id = get_current_user_id();
        $card_id = intval($_POST['card_id']);
        $box_id = intval($_POST['box_id']);
        $status = intval($_POST['status']); // 1, 2, 3

        $current_time = current_time('mysql');
        $next_review = $current_time;

        if ($status == 1) {
            $next_review = $current_time;
        } elseif ($status == 2) {
            $next_review = date('Y-m-d H:i:s', strtotime('+1 day', strtotime($current_time)));
        } elseif ($status == 3) {
            $next_review = date('Y-m-d H:i:s', strtotime('+3 days', strtotime($current_time)));
        }

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $this->table_name WHERE user_id = %d AND card_id = %d",
            $user_id, $card_id
        ));

        if ($exists) {
            $wpdb->update(
                $this->table_name,
                array(
                    'next_review' => $next_review,
                    'last_status' => $status,
                    'box_id' => $box_id
                ),
                array('id' => $exists),
                array('%s', '%d', '%d'),
                array('%d')
            );
        } else {
            $wpdb->insert(
                $this->table_name,
                array(
                    'user_id' => $user_id,
                    'card_id' => $card_id,
                    'box_id' => $box_id,
                    'next_review' => $next_review,
                    'last_status' => $status
                ),
                array('%d', '%d', '%d', '%s', '%d')
            );
        }

        wp_send_json_success();
    }
}
