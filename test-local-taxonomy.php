<?php
require_once('wp-load.php');
echo "Looking for collection taxonomies:\n";
foreach (get_taxonomies(array(), 'objects') as $t) {
    if (stripos($t->name, 'collection') !== false || stripos($t->name, 'colection') !== false) {
        echo $t->name . ' - ' . $t->label . "\n";
    }
}
