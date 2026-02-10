jQuery(document).ready(function($) {
    var initialImageSet = menuData.initialImage !== '';
    if (initialImageSet) {
        $('#menu-collection-display-image').css({
            'opacity': '1',
            'background-image': 'url(' + menuData.initialImage + ')'
        });
    }

    // Listen for hover events on menu items within the specified menu
    $('#' + menuData.menuId + ' .ubermenu-item-object-dress_collections').hover(function() {
        var imgSrc = $(this).find('img').attr('src');
        if(!imgSrc) {
            imgSrc = menuData.initialImage;
        }
        // Instantly set opacity to 0 and then change the background and fade it in
        $('#menu-collection-display-image').css('opacity', '0');
        setTimeout(function() {
            $('#menu-collection-display-image').css({
                'background-image': 'url(' + imgSrc + ')',
                'opacity': '1'
            });
        }, 350); // This timeout should match the CSS transition time
    }, function() {
        // Instantly set opacity to 0 and then revert to the initial image and fade it in
        // $('#menu-collection-display-image').css('opacity', '0');
        // setTimeout(function() {
        //     $('#menu-collection-display-image').css({
        //         'background-image': initialImageSet ? 'url(' + menuData.initialImage + ')' : '',
        //         'opacity': '1'
        //     });
        // });
    });
});
