<?php
/* 
 * Remember that this file is only used if you have chosen to override event pages with formats in your event settings!
 * You can also override the single event page completely in any case (e.g. at a level where you can control sidebars etc.), as described here - http://codex.wordpress.org/Post_Types#Template_Files
 * Your file would be named single-event.php
 */
/*
 * This page displays a single event, called during the the_content filter if this is an event page.
 * You can override the default display settings pages by copying this file to yourthemefolder/plugins/events-manager/templates/ and modifying it however you need.
 * You can display events however you wish, there are a few variables made available to you:
 * 
 * $args - the args passed onto EM_Events::output()
 */
global $EM_Event;
/* @var $EM_Event EM_Event */
if (empty($args['id'])) $args['id'] = rand(100, getrandmax()); // prevent warnings
$id = esc_attr($args['id']);
?>
<div class="<?php em_template_classes('view-container'); ?>" id="em-view-<?php echo $id; ?>" data-view="event">
    <div class="<?php em_template_classes('event-single'); ?> em-event-<?php echo esc_attr($EM_Event->event_id); ?> <?php if ($EM_Event->active_status == 0) echo 'em-event-cancelled'; ?>"
         id="em-event-<?php echo $id; ?>" data-view-id="<?php echo $id; ?>">
        <?php
        $format = get_option('dbem_single_event_format');
        $all_categories = $EM_Event->categories->categories;
        $first_category = empty($all_categories) ? (object)[] : $all_categories[array_key_first($all_categories)];
        $book_appointment_link = $first_category->slug == "exhibitions" ? "/book-an-appointment-for-exhibition/" : "/book-an-appointment/";
        $video_for_event = get_field('event_video');
        if (!empty($video_for_event)) {
            $video_str = '<div class="overlay-play-button__overlay">              
                                   <div class="overlay-play-button__play"><div class="triangle triangle--r triangle--sm"></div></div>
                                </div>
                                 <div class="video-container">
                        <video loop controls preload="auto" class="event-video-item">
                            <source src="' . $video_for_event['url'] . '" type="' . $video_for_event['mime_type'] . '">
                            Your browser does not support the video tag.
                        </video>
                    </div>';
            $format = str_replace("#_EVENTIMAGE{medium}", "#_EVENTIMAGE{medium}" . $video_str, $format);
        }
        $format = str_replace("#_EVENTNOTES", "#_EVENTEXCERPT", $format);
        // Just to remove bookings block
        $format = str_replace("{has_bookings}", "{has_bookings2}", $format);
        $format = str_replace("{/has_bookings}", "{/has_bookings2}", $format);
        $external_reg_link = get_field('external_registration_link');
        $book_appointment_link = $book_appointment_link . '?event_id=' . $EM_Event->id;
        if (!empty($external_reg_link)) {
            $book_appointment_link = $external_reg_link;
        }
        $appointment_button = '<div class="button-full-width-wrapper appointment-button-wrapper"><a class="bw-button book-appointment-button button--force button--force--dark-filled" href="' . $book_appointment_link . '"><span>Book an appointment</span></a></div>';
        $format = str_replace('<section class="em-item-header"', $appointment_button . '<section class="em-item-header"', $format);

        echo $EM_Event->output($format);
        ?>
    </div>
</div>
	