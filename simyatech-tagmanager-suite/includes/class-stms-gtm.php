<?php
defined( 'ABSPATH' ) || exit;

/**
 * Prints the Google Tag Manager snippet for the container chosen under
 * Tools > Tag Manager Suite.
 *
 * The head script runs right after the dataLayer bootstrap (STMS_Assets, at
 * priority 1), so GTM finds the array that every earlier push used. Nothing is
 * printed while the active version has no container id.
 */
class STMS_Gtm
{
    public static function init()
    {
        add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
        add_action( 'wp_body_open', array( __CLASS__, 'body' ), 0 );
    }

    /**
     * @return array|null
     */
    private static function container()
    {
        if ( is_admin() ) {
            return null;
        }

        return STMS_Settings::active_container();
    }

    /**
     * Query string GTM needs for an environment, empty for the live version.
     *
     * @param array $container
     * @return string
     */
    private static function environment_query( $container )
    {
        if ( $container['gtm_auth'] === '' || $container['gtm_preview'] === '' ) {
            return '';
        }

        return '&gtm_auth=' . rawurlencode( $container['gtm_auth'] )
            . '&gtm_preview=' . rawurlencode( $container['gtm_preview'] )
            . '&gtm_cookies_win=x';
    }

    public static function head()
    {
        $container = self::container();

        if ( ! $container ) {
            return;
        }

        // Google's standard snippet. The id and environment were validated on
        // save; they are still JSON-encoded here so nothing can break out.
        $id = wp_json_encode( $container['container_id'] );
        $query = wp_json_encode( self::environment_query( $container ) );

        echo "<!-- Google Tag Manager (SimyaTech TMS, " . esc_html( $container['slot'] ) . ") -->\n";
        echo "<script>(function(w,d,s,l,i,q){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});"
            . "var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';"
            . "j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl+q;f.parentNode.insertBefore(j,f);"
            . "})(window,document,'script','dataLayer'," . $id . "," . $query . ");</script>\n";
        echo "<!-- End Google Tag Manager -->\n";
    }

    public static function body()
    {
        $container = self::container();

        if ( ! $container ) {
            return;
        }

        $src = 'https://www.googletagmanager.com/ns.html?id=' . rawurlencode( $container['container_id'] )
            . self::environment_query( $container );

        echo '<noscript><iframe src="' . esc_url( $src ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
    }
}
