window.$ = jQuery;
$(document).ready(function () {
    $(".btn-nav").click(function () {
        $(this).toggleClass("open"), $(".header-mobile").toggleClass("open")
    }), $(".btn-filter").on("click", function () {
        $(".filter-col").toggleClass("active")
    });
    $(".main-page-title_bg").animate({width: "100%"}, 1500);

});
$.fn.wpcf7NotValidTip = function (message) {
    return this.each(function () {
        var into = $(this);

        $theParent = into.parent("span");
        $parentInp = $theParent.parent("input");

        into.find(':input').css('border-color', '#d73333');

        into.find(':input').mouseover(function () {
            into.find(':input').css('border-color', '#cccccc');
        });
        into.find(':input').focus(function () {
            into.find(':input').css('border-color', '#cccccc');
        });
    });
};
$(document).ready(function () {
    $('#partnership').click(function () {
        $('.partnershipBlock-partnership').slideToggle(300);
        if ($('.partnershipBlock-exlusive').css('display') != 'none') {
            $('.partnershipBlock-exlusive').slideToggle(300);
        }
        if ($('.partnershipBlock-franchise').css('display') != 'none') {
            $('.partnershipBlock-franchise').slideToggle(300);
        }
        return false;
    });

    $('#exlusive').click(function () {
        $('.partnershipBlock-exlusive').slideToggle(300);
        if ($('.partnershipBlock-partnership').css('display') != 'none') {
            $('.partnershipBlock-partnership').slideToggle(300);
        }
        if ($('.partnershipBlock-franchise').css('display') != 'none') {
            $('.partnershipBlock-franchise').slideToggle(300);
        }
        return false;
    });

    $('#franchise').click(function () {
        $('.partnershipBlock-franchise').slideToggle(300);
        if ($('.partnershipBlock-partnership').css('display') != 'none') {
            $('.partnershipBlock-partnership').slideToggle(300);
        }
        if ($('.partnershipBlock-exlusive').css('display') != 'none') {
            $('.partnershipBlock-exlusive').slideToggle(300);
        }
        return false;
    });
});

$(document).ready(function () {
    $("input[type='date']").flatpickr();
    $(".date-time-input").flatpickr({
        enableTime: true
    });

    const exhibitionInput = $("input[name='exhibition-name']");
    if(exhibitionInput.length) {
        exhibitionInput.val($(".event-name").html());
    }

    function checkValue() {
        var value = $(this).val().trim();
        if (value !== "") {
            $(this).addClass('has-content');
        } else {
            $(this).removeClass('has-content');
        }
    }

    $('form .group input:not([type=radio],[type=button]), form .group textarea').each(checkValue);

    $('form').on('focusin focusout input', '.group input:not([type=radio],[type=button]), .group textarea', checkValue);
});
