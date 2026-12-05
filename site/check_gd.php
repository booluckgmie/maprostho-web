<?php
// Check if GD library is enabled
if (extension_loaded('gd') && function_exists('gd_info')) {
    echo "GD library is enabled";
} else {
    echo "GD library is not enabled";
}
?>
