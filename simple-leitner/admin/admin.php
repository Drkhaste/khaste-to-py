<?php

if (!defined('ABSPATH')) exit;

class Simple_Leitner_Admin {

    public function __construct() {
        add_action('init', array($this, 'register_post_types'));
        add_action('add_meta_boxes', array($this, 'add_card_meta_boxes'));
        add_action('save_post', array($this, 'save_card_meta'));
        add_action('save_post_sl_box', array($this, 'save_box_meta_data'));
        add_action('admin_menu', array($this, 'add_admin_pages'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));


        // AJAX handlers for filtering flashcards
        add_action('wp_ajax_sl_get_lessons', array($this, 'ajax_get_lessons'));
        add_action('wp_ajax_sl_get_topics', array($this, 'ajax_get_topics'));
        add_action('wp_ajax_sl_get_flashcards', array($this, 'ajax_get_flashcards'));

        // Hook to clean up user progress when a flashcard is deleted
        add_action('before_delete_post', array($this, 'delete_user_progress_on_flashcard_delete'));
    }

    /**
     * Register Post Types (Boxes & Cards)
     */
    public function register_post_types() {
        // Box Post Type
        register_post_type('sl_box', array(
            'labels' => array(
                'name' => 'جعبه‌های لایتنر',
                'singular_name' => 'جعبه',
                'add_new_item' => 'افزودن جعبه جدید',
                'edit_item' => 'ویرایش جعبه'
            ),
            'public' => false,
            'show_ui' => true,
            'supports' => array('title'),
            'menu_icon' => 'dashicons-welcome-learn-more',
        ));

        // Card Post Type (Deactivated to use the 'flashcard' CPT from med-course-plugin)
        /*
        register_post_type('sl_card', array(
            'labels' => array(
                'name' => 'فلش کارت‌ها',
                'singular_name' => 'کارت',
                'add_new_item' => 'افزودن کارت جدید',
            ),
            'public' => false,
            'show_ui' => true,
            'supports' => array('title'), // Content via Meta Box for cleaner HTML support
            'show_in_menu' => 'edit.php?post_type=sl_box',
        ));
        */
    }

    /**
     * Admin Meta Boxes
     */
    public function add_card_meta_boxes() {
        // This meta box will now appear on the 'flashcard' CPT edit screen.
        add_meta_box('sl_box_assignment', 'جعبه لایتنر', array($this, 'render_leitner_box_meta_box'), 'flashcard', 'side', 'default');
        add_meta_box('sl_add_cards_to_box', 'افزودن کارت‌ها با فیلتر', array($this, 'render_add_cards_to_box_meta_box'), 'sl_box', 'normal', 'high');
    }

    public function render_leitner_box_meta_box($post) {
        $box_id = get_post_meta($post->ID, '_sl_assigned_box', true);

        // Get all boxes for dropdown
        $boxes = get_posts(array('post_type' => 'sl_box', 'numberposts' => -1));

        wp_nonce_field('sl_card_save', 'sl_card_nonce');
        ?>
        <p>
            <label for="sl_assigned_box"><strong>انتخاب جعبه:</strong></label>
            <select name="sl_assigned_box" id="sl_assigned_box" style="width: 100%;">
                <option value="">هیچکدام</option>
                <?php foreach($boxes as $box): ?>
                    <option value="<?php echo $box->ID; ?>" <?php selected($box_id, $box->ID); ?>><?php echo esc_html($box->post_title); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="howto">این فلش کارت را به یک جعبه لایتنر اختصاص دهید.</p>
        </p>
        <?php
    }

    public function save_card_meta($post_id) {
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if (!isset($_POST['sl_card_nonce']) || !wp_verify_nonce($_POST['sl_card_nonce'], 'sl_card_save')) return;

        // We only want to save meta for our 'flashcard' CPT.
        if ( 'flashcard' !== get_post_type( $post_id ) ) return;

        if (isset($_POST['sl_assigned_box'])) {
            update_post_meta($post_id, '_sl_assigned_box', sanitize_text_field($_POST['sl_assigned_box']));
        }
    }

    public function render_add_cards_to_box_meta_box($post) {
        wp_nonce_field('sl_box_save_cards', 'sl_box_cards_nonce');

        $courses = get_posts(array('post_type' => 'course', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
        ?>
        <div id="sl-filter-controls" data-box-id="<?php echo esc_attr($post->ID); ?>">
            <p>
                <label for="sl_course_filter"><strong>دوره:</strong></label>
                <select id="sl_course_filter" name="sl_course_filter" style="width:100%;">
                    <option value="">همه دوره‌ها</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course->ID; ?>"><?php echo esc_html($course->post_title); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p>
                <label for="sl_lesson_filter"><strong>درس:</strong></label>
                <select id="sl_lesson_filter" name="sl_lesson_filter" style="width:100%;" disabled>
                    <option value="">همه درس‌ها</option>
                </select>
            </p>
            <p>
                <label for="sl_topic_filter"><strong>سرفصل:</strong></label>
                <select id="sl_topic_filter" name="sl_topic_filter" style="width:100%;" disabled>
                    <option value="">همه سرفصل‌ها</option>
                </select>
            </p>
        </div>
        <hr>
        <div id="sl-flashcards-list" style="max-height: 300px; overflow-y: auto; border: 1px solid #ccd0d4; padding: 10px;">
            <p>لطفا برای بارگذاری فلش‌کارت‌ها، یک دوره را انتخاب کنید.</p>
        </div>
        <input type="hidden" id="sl_displayed_flashcards" name="displayed_flashcards" value="">
        <?php
    }

    public function save_box_meta_data($post_id) {
        // Standard WordPress security checks
        if (!isset($_POST['sl_box_cards_nonce']) || !wp_verify_nonce($_POST['sl_box_cards_nonce'], 'sl_box_save_cards')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        // Abort if our custom field is not present in the submission.
        // This prevents the logic from running on auto-saves or other programmatic updates,
        // which could wipe the saved meta if they don't include our specific form fields.
        if (!isset($_POST['displayed_flashcards'])) {
            return;
        }

        $selected_cards = isset($_POST['selected_flashcards']) ? array_map('intval', $_POST['selected_flashcards']) : [];
        $displayed_cards_str = sanitize_text_field($_POST['displayed_flashcards']);
        $displayed_cards = !empty($displayed_cards_str) ? array_map('intval', explode(',', $displayed_cards_str)) : [];

        // Add selected cards to the box
        foreach ($selected_cards as $card_id) {
            update_post_meta($card_id, '_sl_assigned_box', $post_id);
        }

        // Determine which cards were deselected and remove them from the box
        $deselected_cards = array_diff($displayed_cards, $selected_cards);
        foreach ($deselected_cards as $card_id) {
            // Only remove it from this box. Don't affect cards assigned to other boxes.
            if (get_post_meta($card_id, '_sl_assigned_box', true) == $post_id) {
                update_post_meta($card_id, '_sl_assigned_box', '');
            }
        }
    }

    // AJAX Handler to get lessons for a course
    public function ajax_get_lessons() {
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        if (!$course_id) {
            wp_send_json_error();
        }

        $lessons = get_posts(array(
            'post_type' => 'lesson',
            'numberposts' => -1,
            'meta_key' => '_mcp_course_id',
            'meta_value' => $course_id,
            'orderby' => 'title',
            'order' => 'ASC'
        ));

        $results = array_map(function($lesson) {
            return ['id' => $lesson->ID, 'title' => $lesson->post_title];
        }, $lessons);

        wp_send_json_success($results);
    }

    // AJAX Handler to get topics for a lesson
    public function ajax_get_topics() {
        $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
        if (!$lesson_id) {
            wp_send_json_error();
        }

        $topics = get_posts(array(
            'post_type' => 'topic',
            'numberposts' => -1,
            'meta_key' => '_mcp_lesson_id',
            'meta_value' => $lesson_id,
            'orderby' => 'title',
            'order' => 'ASC'
        ));

        $results = array_map(function($topic) {
            return ['id' => $topic->ID, 'title' => $topic->post_title];
        }, $topics);

        wp_send_json_success($results);
    }

    // AJAX Handler to get flashcards based on filters
    public function ajax_get_flashcards() {
        $box_id = isset($_POST['box_id']) ? intval($_POST['box_id']) : 0;
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        $lesson_id = isset($_POST['lesson_id']) ? intval($_POST['lesson_id']) : 0;
        $topic_id = isset($_POST['topic_id']) ? intval($_POST['topic_id']) : 0;

        $args = array(
            'post_type' => 'flashcard',
            'numberposts' => -1,
            'meta_query' => array('relation' => 'AND')
        );

        if ($topic_id) {
            $args['meta_query'][] = array('key' => '_mcp_topic_id', 'value' => $topic_id, 'compare' => '=');
        } elseif ($lesson_id) {
            $args['meta_query'][] = array('key' => '_mcp_lesson_id', 'value' => $lesson_id, 'compare' => '=');
        } elseif ($course_id) {
            $args['meta_query'][] = array('key' => '_mcp_course_id', 'value' => $course_id, 'compare' => '=');
        } else {
             wp_send_json_success([]); // Don't load all flashcards by default
        }

        $flashcards = get_posts($args);

        $results = array_map(function($card) use ($box_id) {
            $assigned_box = get_post_meta($card->ID, '_sl_assigned_box', true);
            return [
                'id' => $card->ID,
                'question' => get_post_meta($card->ID, '_mcp_question', true),
                'in_box' => ($assigned_box == $box_id)
            ];
        }, $flashcards);

        wp_send_json_success($results);
    }


    /**
     * Admin Guide Page
     */
    public function add_admin_pages() {
        add_submenu_page(
            'edit.php?post_type=sl_box',
            'راهنمای استفاده',
            'راهنما',
            'manage_options',
            'sl-guide',
            array($this, 'render_guide_page')
        );
    }

    public function render_guide_page() {
        ?>
        <div class="wrap">
            <h1>راهنمای افزونه جعبه لایتنر ساده</h1>
            <p>این افزونه به شما اجازه می‌دهد فلش‌کارت‌های آموزشی ایجاد کنید.</p>

            <h2>نحوه استفاده مدیر سایت:</h2>
            <ol>
                <li>ابتدا از منوی "جعبه‌های لایتنر"، یک <strong>جعبه جدید</strong> ایجاد کنید (مثلاً: لغات انگلیسی).</li>
                <li>سپس وارد بخش "فلش کارت‌ها" شوید و کارت‌های جدید بسازید.</li>
                <li>برای هر کارت، جعبه‌ی مربوطه، متن روی کارت (سوال) و پشت کارت (جواب) را وارد کنید. می‌توانید از تصاویر و HTML استفاده کنید.</li>
                <li>یک برگه در وردپرس بسازید و شورت‌کد <code>[simple_leitner]</code> را درون آن قرار دهید تا پنل مطالعه برای کاربران نمایش داده شود.</li>
            </ol>

            <h2>منطق زمانی (الگوریتم):</h2>
            <ul>
                <li><strong>در حال یادگیری:</strong> کارت‌هایی که کاربر هنوز ندیده است یا زمان مرورشان رسیده است.</li>
                <li><strong>پاسخ: بلد نبودم:</strong> کارت در همان لحظه (دسته در حال یادگیری) باقی می‌ماند و باید دوباره مرور شود.</li>
                <li><strong>پاسخ: با شک بلد بودم:</strong> کارت برای مرور <strong>۲۴ ساعت بعد</strong> تنظیم می‌شود.</li>
                <li><strong>پاسخ: مسلط بودم:</strong> کارت برای مرور <strong>۳ روز بعد</strong> تنظیم می‌شود.</li>
            </ul>
        </div>
        <?php
    }

    /**
     * Deletes user progress associated with a flashcard when it's permanently deleted.
     */
    public function delete_user_progress_on_flashcard_delete($post_id) {
        global $wpdb;

        // Check if the post being deleted is a flashcard
        if (get_post_type($post_id) !== 'flashcard') {
            return;
        }

        // Get the custom table name
        $table_name = $wpdb->prefix . 'sl_user_progress';

        // Delete all progress records for the given card_id
        $wpdb->delete($table_name, array('card_id' => $post_id), array('%d'));
    }

    /**
     * Enqueue admin scripts and styles.
     */
    public function enqueue_admin_scripts($hook) {
        global $post;

        // Only load our script on the 'sl_box' edit screen
        if ($hook == 'post-new.php' || $hook == 'post.php') {
            if (isset($post->post_type) && $post->post_type === 'sl_box') {
                $script_path = SL_PLUGIN_DIR . 'assets/js/admin-filters.js';
                $script_version = file_exists($script_path) ? filemtime($script_path) : '1.0.0';

                wp_enqueue_script(
                    'sl-admin-filters',
                    SL_PLUGIN_URL . 'assets/js/admin-filters.js',
                    array('jquery'),
                    $script_version,
                    true // in footer
                );
            }
        }
    }
}
