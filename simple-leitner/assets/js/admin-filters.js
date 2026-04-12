jQuery(document).ready(function($) {
    var boxId = $('#sl-filter-controls').data('box-id');

    function updateFlashcards() {
        var courseId = $('#sl_course_filter').val();
        var lessonId = $('#sl_lesson_filter').val();
        var topicId = $('#sl_topic_filter').val();
        var listContainer = $('#sl-flashcards-list');

        listContainer.html('<p>در حال بارگذاری...</p>');

        $.post(ajaxurl, {
            action: 'sl_get_flashcards',
            course_id: courseId,
            lesson_id: lessonId,
            topic_id: topicId,
            box_id: boxId
        }, function(response) {
            var displayed_ids = [];
            if (response.success && response.data.length > 0) {
                var html = '<ul>';
                $.each(response.data, function(index, card) {
                    displayed_ids.push(card.id);
                    var checked = card.in_box ? 'checked' : '';
                    var question = card.question ? card.question.substring(0, 80) + '...' : 'بدون سوال';
                    html += '<li><label><input type="checkbox" name="selected_flashcards[]" value="' + card.id + '" ' + checked + '> ' + question + '</label></li>';
                });
                html += '</ul>';
                listContainer.html(html);
            } else {
                listContainer.html('<p>هیچ فلش کارتی یافت نشد.</p>');
            }
            $('#sl_displayed_flashcards').val(displayed_ids.join(','));
        });
    }

    $('#sl_course_filter').on('change', function() {
        var courseId = $(this).val();
        var lessonSelect = $('#sl_lesson_filter');
        var topicSelect = $('#sl_topic_filter');

        lessonSelect.prop('disabled', true).html('<option value="">همه درس‌ها</option>');
        topicSelect.prop('disabled', true).html('<option value="">همه سرفصل‌ها</option>');

        if (courseId) {
            $.post(ajaxurl, { action: 'sl_get_lessons', course_id: courseId }, function(response) {
                if (response.success) {
                    $.each(response.data, function(index, lesson) {
                        lessonSelect.append($('<option>', { value: lesson.id, text: lesson.title }));
                    });
                    lessonSelect.prop('disabled', false);
                }
            });
        }
        updateFlashcards();
    });

    $('#sl_lesson_filter').on('change', function() {
        var lessonId = $(this).val();
        var topicSelect = $('#sl_topic_filter');

        topicSelect.prop('disabled', true).html('<option value="">همه سرفصل‌ها</option>');

        if (lessonId) {
            $.post(ajaxurl, { action: 'sl_get_topics', lesson_id: lessonId }, function(response) {
                 if (response.success) {
                    $.each(response.data, function(index, topic) {
                        topicSelect.append($('<option>', { value: topic.id, text: topic.title }));
                    });
                    topicSelect.prop('disabled', false);
                }
            });
        }
        updateFlashcards();
    });

    $('#sl_topic_filter').on('change', updateFlashcards);
});
