<?php
/**
 * Plugin Name:       Deevulga
 * Plugin URI:        https://deevulga.com.br/wordpress
 * Description:       Show ads from the Deevulga ad network with automatic in-post placement, a shortcode and a widget.
 * Version:           0.3.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Deevulga
 * Author URI:        https://deevulga.com.br
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       deevulga
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DEEVULGA_VERSION', '0.3.0');
define('DEEVULGA_OPTION', 'deevulga_settings');
define('DEEVULGA_DEFAULT_EDGE', 'https://edge.deevulga.com.br');

/** Bundled pt_BR translation, used until translate.wordpress.org has one. */
add_action('init', function () {
    load_plugin_textdomain('deevulga', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

function deevulga_settings(): array
{
    $defaults = [
        'edge_url'        => DEEVULGA_DEFAULT_EDGE,
        'zone_in_content' => '',
        'after_paragraph' => 3,
        'zone_after_post' => '',
        'require_consent' => 0,
        'verify_token'    => '',
        'fallback_html'   => '',
    ];
    return wp_parse_args(get_option(DEEVULGA_OPTION, []), $defaults);
}

function deevulga_valid_zone(string $zone): bool
{
    return (bool) preg_match('/^z_[a-z0-9_]{4,64}$/', $zone);
}

/** Accepts the bare code or the whole meta tag copied from the dashboard. */
function deevulga_clean_verify_token(string $value): string
{
    if (preg_match('/[a-f0-9]{16,64}/', strtolower($value), $m)) {
        return $m[0];
    }
    return '';
}

// Site ownership check: the dashboard looks for this meta tag on the home page.
add_action('wp_head', function () {
    $token = deevulga_settings()['verify_token'];
    if ($token === '' || !(is_front_page() || is_home())) {
        return;
    }
    printf('<meta name="deevulga-verification" content="%s">' . "\n", esc_attr($token));
}, 1);

/**
 * Markup of one ad zone. The tag (t.js) is enqueued once, only on pages that have a zone.
 *
 * The backup code goes inside an inert <template>: the tag only renders it when the network does not
 * answer in time. When there is simply no ad, the tag uses the backup set for the zone in the dashboard.
 */
function deevulga_zone_html(string $zone): string
{
    if (!deevulga_valid_zone($zone)) {
        return '';
    }
    deevulga_enqueue_tag();
    $fallback = deevulga_settings()['fallback_html'];
    $inner = $fallback !== '' ? '<template data-deevulga-fallback>' . $fallback . '</template>' : '';
    return '<div class="deevulga-zone" data-deevulga-zone="' . esc_attr($zone) . '">' . $inner . '</div>';
}

/**
 * The backup code is raw HTML with scripts (usually AdSense), so only users allowed to post
 * unfiltered HTML can change it. Everyone else keeps the saved value.
 */
function deevulga_clean_fallback($value, string $current): string
{
    if (!current_user_can('unfiltered_html')) {
        return $current;
    }
    $value = trim(wp_unslash((string) $value));
    if (stripos($value, '</template') !== false || strlen($value) > 20000) {
        return $current;
    }
    return $value;
}

function deevulga_enqueue_tag(): void
{
    if (wp_script_is('deevulga-tag', 'enqueued')) {
        return;
    }
    $edge = untrailingslashit(deevulga_settings()['edge_url']);
    if ($edge === '') {
        $edge = DEEVULGA_DEFAULT_EDGE;
    }
    // WordPress 6.3+ accepts a loading strategy; older versions read the array as "in footer".
    wp_enqueue_script('deevulga-tag', $edge . '/t.js', [], DEEVULGA_VERSION, ['in_footer' => true, 'strategy' => 'async']);
}

// The tag reads its options from attributes of its own <script> element.
add_filter('script_loader_tag', function ($tag, $handle) {
    if ($handle !== 'deevulga-tag') {
        return $tag;
    }
    $attrs = ' async';
    if (deevulga_settings()['require_consent']) {
        $attrs .= ' data-consent="required"';
    }
    if (strpos($tag, ' async') !== false) {
        $attrs = str_replace(' async', '', $attrs);
    }
    return str_replace(' src=', $attrs . ' src=', $tag);
}, 10, 2);

// Shortcode: [deevulga zone="z_xxxxxxxx"]
add_shortcode('deevulga', function ($atts) {
    $atts = shortcode_atts(['zone' => ''], $atts, 'deevulga');
    return deevulga_zone_html(sanitize_text_field($atts['zone']));
});

// Automatic placement in posts: after paragraph N and at the end of the post.
add_filter('the_content', function ($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $s = deevulga_settings();
    if (deevulga_valid_zone($s['zone_in_content'])) {
        $n = max(1, (int) $s['after_paragraph']);
        $parts = explode('</p>', $content);
        if (count($parts) > $n) {
            $out = '';
            $last = count($parts) - 1;
            foreach ($parts as $i => $part) {
                $out .= $part . ($i < $last ? '</p>' : '');
                if ($i === $n - 1) {
                    $out .= deevulga_zone_html($s['zone_in_content']);
                }
            }
            $content = $out;
        }
    }
    if (deevulga_valid_zone($s['zone_after_post'])) {
        $content .= deevulga_zone_html($s['zone_after_post']);
    }
    return $content;
}, 20);

// Classic widget.
class Deevulga_Zone_Widget extends WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'deevulga_zone',
            __('Deevulga: ad zone', 'deevulga'),
            ['description' => __('Shows an ad zone from the Deevulga network.', 'deevulga')]
        );
    }

    public function widget($args, $instance)
    {
        $html = deevulga_zone_html($instance['zone'] ?? '');
        if ($html === '') {
            return;
        }
        echo wp_kses_post($args['before_widget']);
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built in deevulga_zone_html: esc_attr on the key, and the backup code can only be saved by users with unfiltered_html.
        echo wp_kses_post($args['after_widget']);
    }

    public function form($instance)
    {
        $zone = $instance['zone'] ?? '';
        printf(
            '<p><label for="%1$s">%4$s</label><input class="widefat" id="%1$s" name="%2$s" type="text" value="%3$s"></p>',
            esc_attr($this->get_field_id('zone')),
            esc_attr($this->get_field_name('zone')),
            esc_attr($zone),
            esc_html__('Zone key (z_...)', 'deevulga')
        );
        return '';
    }

    public function update($new_instance, $old_instance)
    {
        $zone = sanitize_text_field($new_instance['zone'] ?? '');
        return ['zone' => deevulga_valid_zone($zone) ? $zone : ''];
    }
}
add_action('widgets_init', function () {
    register_widget('Deevulga_Zone_Widget');
});

// Settings page.
add_action('admin_menu', function () {
    add_options_page('Deevulga', 'Deevulga', 'manage_options', 'deevulga', 'deevulga_settings_page');
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $url = admin_url('options-general.php?page=deevulga');
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'deevulga') . '</a>');
    return $links;
});

add_action('admin_init', function () {
    register_setting('deevulga', DEEVULGA_OPTION, [
        'type'              => 'array',
        'sanitize_callback' => 'deevulga_sanitize_settings',
    ]);
});

function deevulga_sanitize_settings($in): array
{
    $in = is_array($in) ? $in : [];
    $zone_in = sanitize_text_field($in['zone_in_content'] ?? '');
    $zone_after = sanitize_text_field($in['zone_after_post'] ?? '');
    $edge = esc_url_raw($in['edge_url'] ?? '', ['https']);
    return [
        'edge_url'        => $edge !== '' ? $edge : DEEVULGA_DEFAULT_EDGE,
        'zone_in_content' => deevulga_valid_zone($zone_in) ? $zone_in : '',
        'after_paragraph' => max(1, min(20, (int) ($in['after_paragraph'] ?? 3))),
        'zone_after_post' => deevulga_valid_zone($zone_after) ? $zone_after : '',
        'require_consent' => empty($in['require_consent']) ? 0 : 1,
        'verify_token'    => deevulga_clean_verify_token(sanitize_text_field($in['verify_token'] ?? '')),
        'fallback_html'   => deevulga_clean_fallback($in['fallback_html'] ?? '', deevulga_settings()['fallback_html']),
    ];
}

function deevulga_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $s = deevulga_settings();
    $name = DEEVULGA_OPTION;
    ?>
    <div class="wrap">
        <h1>Deevulga</h1>
        <p>
            <?php
            echo wp_kses(
                sprintf(
                    /* translators: %s: link to the Deevulga publisher dashboard */
                    esc_html__('Create your zones in the %s (Sites and zones) and paste their keys below. Keys start with z_.', 'deevulga'),
                    '<a href="https://app.deevulga.com.br/sites" target="_blank" rel="noopener">' . esc_html__('Deevulga publisher dashboard', 'deevulga') . '</a>'
                ),
                ['a' => ['href' => [], 'target' => [], 'rel' => []]]
            );
            ?>
        </p>
        <form method="post" action="options.php">
            <?php settings_fields('deevulga'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="deevulga-verify"><?php esc_html_e('Site verification code', 'deevulga'); ?></label></th>
                    <td>
                        <input id="deevulga-verify" class="regular-text" name="<?php echo esc_attr($name); ?>[verify_token]" value="<?php echo esc_attr($s['verify_token']); ?>">
                        <p class="description"><?php esc_html_e('Paste the code (or the whole meta tag) shown in the dashboard when you add your site, save, and then click Verify in the dashboard. You can remove it after the site is verified.', 'deevulga'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="deevulga-in"><?php esc_html_e('Zone inside the post', 'deevulga'); ?></label></th>
                    <td>
                        <input id="deevulga-in" class="regular-text" name="<?php echo esc_attr($name); ?>[zone_in_content]" value="<?php echo esc_attr($s['zone_in_content']); ?>" placeholder="z_...">
                        <label for="deevulga-after-p"><?php esc_html_e('after paragraph', 'deevulga'); ?></label>
                        <input id="deevulga-after-p" type="number" min="1" max="20" style="width:5em" name="<?php echo esc_attr($name); ?>[after_paragraph]" value="<?php echo esc_attr((string) $s['after_paragraph']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="deevulga-after"><?php esc_html_e('Zone at the end of the post', 'deevulga'); ?></label></th>
                    <td><input id="deevulga-after" class="regular-text" name="<?php echo esc_attr($name); ?>[zone_after_post]" value="<?php echo esc_attr($s['zone_after_post']); ?>" placeholder="z_..."></td>
                </tr>
                <tr>
                    <th scope="row"><label for="deevulga-fallback"><?php esc_html_e('Backup ad code', 'deevulga'); ?></label></th>
                    <td>
                        <textarea id="deevulga-fallback" class="large-text code" rows="4" name="<?php echo esc_attr($name); ?>[fallback_html]" placeholder="&lt;ins class=&quot;adsbygoogle&quot; ...&gt;&lt;/ins&gt;" <?php disabled(!current_user_can('unfiltered_html')); ?>><?php echo esc_textarea($s['fallback_html']); ?></textarea>
                        <p class="description"><?php esc_html_e('Optional. Shown when the Deevulga network does not answer within 2 seconds, for example your AdSense ad unit. When there is no Deevulga ad, the backup set for each zone in the dashboard is used. Keep the AdSense loader script in your theme or in the AdSense plugin, not here.', 'deevulga'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Consent (LGPD)', 'deevulga'); ?></th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr($name); ?>[require_consent]" value="1" <?php checked($s['require_consent'], 1); ?>>
                            <?php esc_html_e('Only show ads after the visitor answers the cookie banner', 'deevulga'); ?></label>
                        <p class="description">
                            <?php
                            echo wp_kses(
                                sprintf(
                                    /* translators: 1: JavaScript call to accept, 2: JavaScript call to decline */
                                    esc_html__('Your banner must call %1$s on accept and %2$s on decline. Consent plugins compatible with IAB TCF v2 work without code.', 'deevulga'),
                                    '<code>deevulga.consent(true)</code>',
                                    '<code>deevulga.consent(false)</code>'
                                ),
                                ['code' => []]
                            );
                            ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="deevulga-edge"><?php esc_html_e('Network address', 'deevulga'); ?></label></th>
                    <td>
                        <input id="deevulga-edge" class="regular-text" name="<?php echo esc_attr($name); ?>[edge_url]" value="<?php echo esc_attr($s['edge_url']); ?>">
                        <p class="description"><?php esc_html_e('Leave as is unless Deevulga support asks you to change it.', 'deevulga'); ?></p>
                    </td>
                </tr>
            </table>
            <p>
                <?php
                echo wp_kses(
                    sprintf(
                        /* translators: 1: shortcode example, 2: widget name */
                        esc_html__('You can also use the shortcode %1$s anywhere, or the widget "%2$s" in sidebars.', 'deevulga'),
                        '<code>[deevulga zone="z_..."]</code>',
                        esc_html__('Deevulga: ad zone', 'deevulga')
                    ),
                    ['code' => []]
                );
                ?>
            </p>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
