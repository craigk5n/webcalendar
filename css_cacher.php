<?php
define( '_ISVALID', true );

require_once 'includes/translate.php';
require_once 'includes/config.php';
require_once 'includes/dbi4php.php';
require_once 'includes/formvars.php';
require_once 'includes/functions.php';

do_config();
require_once "includes/$user_inc";
require_once 'includes/access.php';
require_once 'includes/gradient.php';
require_once 'includes/validate.php';

load_global_settings();
session_name(getSessionName());
@session_start();
$empTmp = ( ! empty( $_SESSION['webcal_tmp_login'] ) );

// Whose style to render. Only the requester's own: a login one of this
// session's pages chose server-side (webcal_tmp_login, set by pref.php and
// admin.php after their own authorization checks), the session's login, the
// login the web server authenticated (HTTP auth), the single-user login, or
// the public defaults. The 'login' parameter stays in the URL as a cache key
// but no longer picks the user: honoring it let anyone, logged in or not,
// read any user's style preferences.
$GLOBALS['user'] = css_cacher_user( $empTmp
  ? $_SESSION['webcal_tmp_login'] : '',
  $_SESSION['webcal_login'] ?? '',
  ! empty( $use_http_auth )
    ? ( $_SERVER['PHP_AUTH_USER'] ?? $_SERVER['REMOTE_USER'] ?? '' ) : '',
  ( $single_user ?? 'N' ) === 'Y' ? ( $single_user_login ?? '' ) : '' );
load_user_preferences( $GLOBALS['user'] );

unset( $_SESSION['webcal_tmp_login'] );

// If we are calling from admin or pref, expire CSS yesterday.
// Otherwise, expire tomorrow.
$expTime = time() + 86400;

if( $empTmp )
  $expTime = time() - 86400;

header( 'Content-type: text/css' );
header( 'Cache-Control: Public' );
header( 'Pragma: Public' );

send_no_cache_header();

require_once 'includes/css/styles.php';

?>
