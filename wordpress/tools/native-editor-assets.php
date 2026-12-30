<?php
if (!defined('WP_CLI')) exit;
echo '<!doctype html><html><head><meta charset="utf-8"></head><body><div id="result"></div>';
wp_enqueue_script('wp-block-library');
wp_enqueue_script('wp-format-library');
wp_print_scripts();
echo '<script>window.acWorkbenchReady=true;</script></body></html>';
