<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tools > Tag Manager Suite: which Google Tag Manager container the site loads.
 *
 * Two slots, v4 and v5, each holding a container id and, optionally, the
 * gtm_auth / gtm_preview pair of a GTM environment. One slot is active at a
 * time, so switching container versions is a radio button, not a deploy.
 * Since 1.4.1 the page also holds the GA4 measurement id.
 *
 * Everything lives in a single wp_options row (`stms_settings`). Only
 * validated ids and tokens are stored, never raw HTML: the snippet itself is
 * built by STMS_Gtm.
 */
class STMS_Settings
{
    const OPTION = 'stms_settings';
    const GROUP = 'stms_settings_group';
    const PAGE = 'stms-settings';
    const CAPABILITY = 'manage_options';

    /** Container slots, in the order the page shows them. */
    const SLOTS = array( 'v4', 'v5' );

    public static function init()
    {
        add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register' ) );
    }

    /**
     * @return array
     */
    public static function defaults()
    {
        $slot = array( 'container_id' => '', 'gtm_auth' => '', 'gtm_preview' => '' );

        return array(
            'active' => 'v5',
            'v4' => $slot,
            'v5' => $slot,
            // GA4 measurement id (G-...). Not tied to a slot: it only lets the
            // tracker ask gtag for the GA4 client id.
            'measurement_id' => '',
        );
    }

    /**
     * The stored settings, always complete: a missing key falls back to its
     * default, so callers never have to check.
     *
     * @return array
     */
    public static function get()
    {
        $stored = get_option( self::OPTION, array() );
        $settings = self::defaults();

        if ( ! is_array( $stored ) ) {
            return $settings;
        }

        if ( isset( $stored['active'] ) && in_array( $stored['active'], self::SLOTS, true ) ) {
            $settings['active'] = $stored['active'];
        }

        foreach ( self::SLOTS as $slot ) {
            if ( isset( $stored[ $slot ] ) && is_array( $stored[ $slot ] ) ) {
                $settings[ $slot ] = array_merge( $settings[ $slot ], array_intersect_key( $stored[ $slot ], $settings[ $slot ] ) );
            }
        }

        if ( isset( $stored['measurement_id'] ) && is_string( $stored['measurement_id'] ) ) {
            $settings['measurement_id'] = $stored['measurement_id'];
        }

        return $settings;
    }

    /**
     * @return string GA4 measurement id, or '' when none is set
     */
    public static function measurement_id()
    {
        $settings = self::get();

        return $settings['measurement_id'];
    }

    /**
     * @return string id of the container being printed, or '' when none is
     */
    public static function active_container_id()
    {
        $container = self::active_container();

        return ( is_array( $container ) && isset( $container['container_id'] ) ) ? (string) $container['container_id'] : '';
    }

    /**
     * The container the site should load now, or null when the active slot has
     * no container id - in which case nothing is printed.
     *
     * @return array|null container_id / gtm_auth / gtm_preview, plus slot
     */
    public static function active_container()
    {
        $settings = self::get();
        $slot = $settings['active'];
        $container = $settings[ $slot ];

        if ( $container['container_id'] === '' ) {
            return null;
        }

        $container['slot'] = $slot;

        return apply_filters( 'stms_gtm_container', $container );
    }

    public static function add_page()
    {
        add_management_page(
            __( 'Tag Manager Suite', 'simyatech-tagmanager-suite' ),
            __( 'Tag Manager Suite', 'simyatech-tagmanager-suite' ),
            self::CAPABILITY,
            self::PAGE,
            array( __CLASS__, 'render' )
        );
    }

    public static function register()
    {
        register_setting( self::GROUP, self::OPTION, array(
            'type' => 'array',
            'sanitize_callback' => array( __CLASS__, 'sanitize' ),
            'default' => self::defaults(),
        ) );
    }

    /**
     * Keeps only well-formed values. A malformed field keeps its previous
     * value and reports why, so one typo cannot blank a working container.
     *
     * @param mixed $input
     * @return array
     */
    public static function sanitize( $input )
    {
        $previous = self::get();
        $clean = self::defaults();
        $input = is_array( $input ) ? $input : array();

        $clean['active'] = ( isset( $input['active'] ) && in_array( $input['active'], self::SLOTS, true ) )
            ? $input['active']
            : $previous['active'];

        $rules = array(
            'container_id' => array( '/^GTM-[A-Z0-9]{4,12}$/', true, __( 'a container id looks like GTM-XXXXXXX', 'simyatech-tagmanager-suite' ) ),
            'gtm_auth' => array( '/^[A-Za-z0-9_-]{1,64}$/', false, __( 'gtm_auth holds only letters, digits, - and _', 'simyatech-tagmanager-suite' ) ),
            'gtm_preview' => array( '/^env-\d{1,6}$/', false, __( 'gtm_preview looks like env-12', 'simyatech-tagmanager-suite' ) ),
        );

        foreach ( self::SLOTS as $slot ) {
            $values = ( isset( $input[ $slot ] ) && is_array( $input[ $slot ] ) ) ? $input[ $slot ] : array();

            foreach ( $rules as $field => $rule ) {
                list( $pattern, $upper, $message ) = $rule;

                $value = isset( $values[ $field ] ) ? trim( sanitize_text_field( (string) $values[ $field ] ) ) : '';
                if ( $upper ) {
                    $value = strtoupper( $value );
                }

                if ( $value === '' || preg_match( $pattern, $value ) ) {
                    $clean[ $slot ][ $field ] = $value;
                    continue;
                }

                $clean[ $slot ][ $field ] = $previous[ $slot ][ $field ];
                add_settings_error(
                    self::OPTION,
                    'stms_' . $slot . '_' . $field,
                    /* translators: 1: slot (v4/v5), 2: what the value should look like */
                    sprintf( __( '%1$s: not saved, %2$s.', 'simyatech-tagmanager-suite' ), strtoupper( $slot ), $message )
                );
            }

            // An environment needs both halves; one alone loads nothing useful.
            if ( ( $clean[ $slot ]['gtm_auth'] === '' ) !== ( $clean[ $slot ]['gtm_preview'] === '' ) ) {
                add_settings_error(
                    self::OPTION,
                    'stms_' . $slot . '_environment',
                    /* translators: %s: slot (v4/v5) */
                    sprintf( __( '%s: an environment needs both gtm_auth and gtm_preview. Both were ignored.', 'simyatech-tagmanager-suite' ), strtoupper( $slot ) )
                );
                $clean[ $slot ]['gtm_auth'] = '';
                $clean[ $slot ]['gtm_preview'] = '';
            }
        }

        $measurement_id = isset( $input['measurement_id'] ) ? strtoupper( trim( sanitize_text_field( (string) $input['measurement_id'] ) ) ) : '';

        if ( $measurement_id === '' || preg_match( '/^G-[A-Z0-9]{4,20}$/', $measurement_id ) ) {
            $clean['measurement_id'] = $measurement_id;
        } else {
            $clean['measurement_id'] = $previous['measurement_id'];
            add_settings_error(
                self::OPTION,
                'stms_measurement_id',
                __( 'GA4 measurement ID: not saved, it looks like G-XXXXXXXXXX.', 'simyatech-tagmanager-suite' )
            );
        }

        return $clean;
    }

    public static function render()
    {
        if ( ! current_user_can( self::CAPABILITY ) ) {
            return;
        }

        $settings = self::get();
        $active = self::active_container();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Tag Manager Suite', 'simyatech-tagmanager-suite' ) ?></h1>

            <?php
            // Only pages under Settings get this automatically; a Tools page
            // has to print "Settings saved" and the validation errors itself.
            settings_errors();
            ?>

            <p>
                <?php if ( $active ) : ?>
                    <?php
                    /* translators: 1: slot (V4/V5), 2: container id */
                    printf( esc_html__( 'Loading now: %1$s, %2$s.', 'simyatech-tagmanager-suite' ), '<strong>' . esc_html( strtoupper( $active['slot'] ) ) . '</strong>', '<code>' . esc_html( $active['container_id'] ) . '</code>' );
                    if ( $active['gtm_preview'] !== '' ) {
                        echo ' ' . esc_html__( 'Environment:', 'simyatech-tagmanager-suite' ) . ' <code>' . esc_html( $active['gtm_preview'] ) . '</code>.';
                    }
                    ?>
                <?php else : ?>
                    <strong><?php esc_html_e( 'No GTM code is loaded: the active version has no container id.', 'simyatech-tagmanager-suite' ) ?></strong>
                <?php endif; ?>
            </p>

            <div class="notice notice-warning inline">
                <p><?php esc_html_e( 'This plugin prints the GTM code itself. Remove any other GTM snippet (theme, header plugin, Site Kit) or every event is sent twice.', 'simyatech-tagmanager-suite' ) ?></p>
                <p><?php esc_html_e( 'The data layer always uses the 1.4.0 field names (booking_source, content_language, no customer_id, no init step). A v4 container built for 1.3.0 receives empty values for the renamed fields.', 'simyatech-tagmanager-suite' ) ?></p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields( self::GROUP ); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Active version', 'simyatech-tagmanager-suite' ) ?></th>
                        <td>
                            <fieldset>
                                <?php foreach ( self::SLOTS as $slot ) : ?>
                                    <label style="margin-right:1.5em">
                                        <input type="radio" name="<?php echo esc_attr( self::OPTION ) ?>[active]" value="<?php echo esc_attr( $slot ) ?>" <?php checked( $settings['active'], $slot ) ?>/>
                                        <?php echo esc_html( strtoupper( $slot ) ) ?>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        </td>
                    </tr>
                </table>

                <?php foreach ( self::SLOTS as $slot ) :
                    $name = self::OPTION . '[' . $slot . ']';
                    $values = $settings[ $slot ];
                    ?>
                    <h2><?php echo esc_html( strtoupper( $slot ) ) ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row"><label for="stms-<?php echo esc_attr( $slot ) ?>-id"><?php esc_html_e( 'Container ID', 'simyatech-tagmanager-suite' ) ?></label></th>
                            <td>
                                <input type="text" class="regular-text code" id="stms-<?php echo esc_attr( $slot ) ?>-id" name="<?php echo esc_attr( $name ) ?>[container_id]" value="<?php echo esc_attr( $values['container_id'] ) ?>" placeholder="GTM-XXXXXXX"/>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="stms-<?php echo esc_attr( $slot ) ?>-auth">gtm_auth</label></th>
                            <td>
                                <input type="text" class="regular-text code" id="stms-<?php echo esc_attr( $slot ) ?>-auth" name="<?php echo esc_attr( $name ) ?>[gtm_auth]" value="<?php echo esc_attr( $values['gtm_auth'] ) ?>"/>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="stms-<?php echo esc_attr( $slot ) ?>-preview">gtm_preview</label></th>
                            <td>
                                <input type="text" class="regular-text code" id="stms-<?php echo esc_attr( $slot ) ?>-preview" name="<?php echo esc_attr( $name ) ?>[gtm_preview]" value="<?php echo esc_attr( $values['gtm_preview'] ) ?>" placeholder="env-12"/>
                                <p class="description"><?php esc_html_e( 'Optional. Only when this version is a GTM environment: copy gtm_auth and gtm_preview from GTM > Admin > Environments > Get snippet. Leave both empty to load the live published version.', 'simyatech-tagmanager-suite' ) ?></p>
                            </td>
                        </tr>
                    </table>
                <?php endforeach; ?>

                <h2><?php esc_html_e( 'GA4', 'simyatech-tagmanager-suite' ) ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="stms-measurement-id"><?php esc_html_e( 'GA4 measurement ID', 'simyatech-tagmanager-suite' ) ?></label></th>
                        <td>
                            <input type="text" class="regular-text code" id="stms-measurement-id" name="<?php echo esc_attr( self::OPTION ) ?>[measurement_id]" value="<?php echo esc_attr( $settings['measurement_id'] ) ?>" placeholder="G-XXXXXXXXXX"/>
                            <p class="description"><?php esc_html_e( 'Optional. The GA4 stream the active container sends to. With it the tracker asks gtag for the GA4 client id; without it the id is read from the _ga cookie. It does not send anything to GA4 by itself: that is the GTM container\'s job.', 'simyatech-tagmanager-suite' ) ?></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
