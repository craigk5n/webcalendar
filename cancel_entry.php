<?php
/* Cancel (or uncancel) an event.
 *
 * A canceled event stays on the calendar -- shown struck through -- rather
 * than being removed. This is an event-level action for the owner/editor,
 * distinct from a participant rejecting their own invitation
 * (reject_entry.php), which only affects that participant's cal_status.
 *
 * Cancellation is offered only for non-repeating events in this release;
 * repeating events must be deleted instead (see CLAUDE.md / PR notes).
 *
 * The flag lives in webcal_entry.cal_canceled; participant cal_status is left
 * at 'A'/'W' so the event remains visible to everyone.
 */
require_once 'includes/init.php';
require_once 'includes/classes/WebCalMailer.php';
$mail = new WebCalMailer;

$error = '';

// Reading a request value triggers the CSRF check in preventHacking()
// (cancel_entry.php is on its GET allowlist in includes/formvars.php).
$id = (int) getValue ( 'id' );
$user = getValue ( 'user' );
$action = getValue ( 'action' );
$uncancel = ( $action == 'uncancel' );
$new_value = ( $uncancel ? 'N' : 'Y' );

// Feature switch (Admin > Settings).
if ( empty ( $ALLOW_EVENT_CANCEL ) || $ALLOW_EVENT_CANCEL != 'Y' )
  $error = print_not_auth();

if ( empty ( $error ) && $readonly == 'Y' )
  $error = print_not_auth();

// Look up the owner and object type.
$owner = $activity_type = '';
if ( empty ( $error ) && $id > 0 ) {
  $res = dbi_execute ( 'SELECT cal_create_by, cal_type FROM webcal_entry
    WHERE cal_id = ?', [$id] );
  if ( $res ) {
    $row = dbi_fetch_row ( $res );
    if ( $row ) {
      $owner = $row[0];
      $activity_type = $row[1];
    }
    dbi_free_result ( $res );
  }
  if ( empty ( $owner ) )
    $error = str_replace ( 'XXX', $id, translate ( 'Invalid entry id XXX.' ) );
}

// Edit authority -- the same set del_entry.php grants for a full delete:
// creator, their assistant, a nonuser-calendar admin, a site admin, or a UAC
// edit grant. A plain participant cannot cancel (they may only Reject).
if ( empty ( $error ) && $id > 0 ) {
  $can_edit = false;
  if ( $owner == $login || ( $is_assistant && $user == $owner )
      || $is_nonuser_admin )
    $can_edit = true;
  if ( $is_admin )
    $can_edit = true;
  if ( access_is_enabled() && ! $is_admin )
    $can_edit = access_user_calendar ( 'edit', $owner );
  if ( ! $can_edit && access_is_enabled() && ! empty ( $user )
      && access_user_calendar ( 'edit', $user ) )
    $can_edit = true;
  if ( ! $can_edit )
    $error = print_not_auth();
}

// Repeating events are not cancelable in this release.
if ( empty ( $error ) && $id > 0 ) {
  $res = dbi_execute ( 'SELECT COUNT( cal_id ) FROM webcal_entry_repeats
    WHERE cal_id = ?', [$id] );
  if ( $res ) {
    $row = dbi_fetch_row ( $res );
    if ( $row && $row[0] > 0 )
      $error = translate (
        'Repeating events cannot be canceled; delete the event instead.' );
    dbi_free_result ( $res );
  }
}

// Flip the event-level flag. A cross-midnight event stores a secondary row
// whose cal_ext_for_id points back here, so update that too.
if ( empty ( $error ) && $id > 0 ) {
  if ( ! dbi_execute ( 'UPDATE webcal_entry SET cal_canceled = ?
    WHERE cal_id = ? OR cal_ext_for_id = ?', [$new_value, $id, $id] ) )
    $error = str_replace ( 'XXX', dbi_error (),
      translate ( 'Database error XXX.' ) );
}

// Log, and notify approved participants (only when canceling, not uncanceling).
if ( empty ( $error ) && $id > 0 ) {
  $log_type = ( strpos ( 'NT', $activity_type ) !== false
    ? LOG_CANCEL_T
    : ( $activity_type == 'J' || $activity_type == 'O'
      ? LOG_CANCEL_J : LOG_CANCEL ) );

  $res = dbi_execute ( 'SELECT cal_login FROM webcal_entry_user
    WHERE cal_id = ? AND cal_status IN ( \'A\', \'W\' )', [$id] );
  $partlogin = [];
  if ( $res ) {
    while ( $row = dbi_fetch_row ( $res ) )
      $partlogin[] = $row[0];
    dbi_free_result ( $res );
  }

  $name = $fmtdate = '';
  $time = '000000';
  $res = dbi_execute ( 'SELECT cal_name, cal_date, cal_time FROM webcal_entry
    WHERE cal_id = ?', [$id] );
  if ( $res ) {
    $row = dbi_fetch_row ( $res );
    if ( $row ) {
      $name = $row[0];
      $fmtdate = $row[1];
      $time = sprintf ( '%06d', $row[2] );
    }
    dbi_free_result ( $res );
  }
  $eventstart = date_to_epoch ( $fmtdate . $time );

  for ( $i = 0, $cnt = count ( $partlogin ); $i < $cnt; $i++ ) {
    // Log type is the same for cancel and uncancel; the note distinguishes
    // them so the activity log is not ambiguous.
    activity_log ( $id, $login, $partlogin[$i], $log_type,
      $uncancel ? translate ( 'Uncanceled' ) : '' );

    // Uncanceling is a quiet correction; do not email about it.
    if ( $uncancel )
      continue;

    $send_user_mail = get_pref_setting ( $partlogin[$i], 'EMAIL_EVENT_CANCELED' );
    $can_mail = 'Y';
    if ( access_is_enabled () )
      $can_mail = access_user_calendar ( 'email', $partlogin[$i], $login );
    $htmlmail = get_pref_setting ( $partlogin[$i], 'EMAIL_HTML' );
    $t_format = get_pref_setting ( $partlogin[$i], 'TIME_FORMAT' );
    user_load_variables ( $partlogin[$i], 'temp' );
    set_env ( 'TZ', get_pref_setting ( $partlogin[$i], 'TIMEZONE' ) );
    $user_language = get_pref_setting ( $partlogin[$i], 'LANGUAGE' );
    if ( $send_user_mail == 'Y' && strlen ( $tempemail )
        && $SEND_EMAIL == 'Y' && $can_mail == 'Y'
        && $partlogin[$i] != $login ) {
      reset_language ( empty ( $user_language ) || $user_language == 'none'
        ? $LANGUAGE : $user_language );
      $msg =
        str_replace ( 'XXX', $tempfullname, translate ( 'Hello, XXX.' ) ) . "\n\n"
       . str_replace ( 'XXX', $login_fullname,
          translate ( 'XXX has canceled an appointment.' ) ) . "\n"
       . str_replace ( 'XXX', $name, translate ( 'Subject XXX' ) ) . "\n"
       . str_replace ( 'XXX', translate ( date_to_str ( $fmtdate ), 'N' ),
          translate ( 'Date XXX' ) ) . "\n"
       . ( empty ( $time ) || $time == '000000' ? ''
          : str_replace ( 'XXX',
            translate ( display_time ( '', 2, $eventstart, $t_format ), 'N' ),
            translate ( 'Time XXX' ) ) );
      if ( ! empty ( $SERVER_URL ) )
        // DON'T change & to &amp; here. Email will handle it.
        $msg .= "\n\n" . $SERVER_URL . 'view_entry.php?id=' . $id . '&em=1';
      $from = ( strlen ( $login_email ) ? $login_email : $EMAIL_FALLBACK_FROM );
      $mail->WC_Send ( $login_fullname, $tempemail, $tempfullname, $name,
        $msg, $htmlmail, $from );
      activity_log ( $id, $login, $partlogin[$i], LOG_NOTIFICATION,
        translate ( 'Notification sent' ) );
    }
  }
}

// Return to login TIMEZONE.
set_env ( 'TZ', $TIMEZONE );

if ( empty ( $error ) && empty ( $mailerError ) ) {
  do_redirect ( 'view_entry.php?id=' . $id
    . ( empty ( $user ) ? '' : '&amp;user=' . urlencode ( $user ) ) );
  exit;
}

$mail->MailError ( $mailerError, $error );
?>
