var slCards = sl_data.cards;
var slCurrentIndex = 0;

jQuery(document).ready(function($) {
    if (typeof slCards !== 'undefined') {
        slRenderCard();
    }
});

function slRenderCard() {
    var card = slCards[slCurrentIndex];
    if(!card) {
        jQuery('#sl-card-display').html('<div class="sl-no-cards">مطالعه این دسته تمام شد. خسته نباشید! <br><a href="' + window.location.pathname + '" class="sl-btn sl-btn-learn" style="width:200px; margin: 20px auto;">بازگشت</a></div>');
        return;
    }

    jQuery('#sl-front').html(card.front);
    jQuery('#sl-back-content').html(card.back);
    jQuery('#sl-back').hide();
    jQuery('#sl-btn-show-ans').show();
    jQuery('#sl-counter').text(slCurrentIndex + 1);
}

function slShowAnswer() {
    jQuery('#sl-btn-show-ans').hide();
    jQuery('#sl-back').fadeIn();
}

function slSubmitResult(status) {
    var card = slCards[slCurrentIndex];

    // Disable buttons temporarily
    jQuery('.sl-action-btns button').prop('disabled', true).css('opacity', '0.5');

    jQuery.post(sl_data.ajax_url, {
        csrfmiddlewaretoken: sl_data.csrf_token,
        card_id: card.id,
        box_id: sl_data.box_id,
        status: status
    }, function(response) {
        if(response.success) {
            // Logic: If status is 1 (Don't Know), User said "Push to end of current queue".
            // In JS, we can simply push this card object to the end of slCards array if status == 1
            if(status == 1) {
                slCards.push(card);
                // Update total count display visually? optional.
            }

            slCurrentIndex++;
            jQuery('.sl-action-btns button').prop('disabled', false).css('opacity', '1');
            slRenderCard();
        } else {
            alert('خطا در ارتباط با سرور');
        }
    });
}
