<?php
require_once 'includes/init.php';

$error = '';
// Public, nonuser (resource) and read-only sessions may not add events to a
// personal calendar.
if ( $login == '__public__' || $is_nonuser || $readonly == 'Y' ) {
  echo print_not_auth();
  exit;
}
// Only proceed if id was passed.
if ( $id > 0 ) {
  // Double check to make sure user doesn't already have the event.
  $is_my_event = $is_private = false;
  $res = dbi_execute ( 'SELECT cal_id
  FROM webcal_entry_user
  WHERE cal_login = ?
    AND cal_id = ?', [$login, $id] );
  if ( $res ) {
    $row = dbi_fetch_row ( $res );
    if ( $row[0] == $id ) {
      $is_my_event = true;
      echo str_replace ( 'XXX', $id,
        translate ( 'Event XXX is already on your calendar.' ) );
      exit;
    }
    dbi_free_result ( $res );
  }
  // Now lets make sure the user is allowed to add the event (not private).
  $res = dbi_execute ( 'SELECT cal_access, cal_create_by, cal_type
  FROM webcal_entry
  WHERE cal_id = ?', [$id] );
  if ( ! $res ) {
    echo str_replace ( 'XXX', $id, translate ( 'Invalid entry id XXX.' ) );
    exit;
  }
  $mayNotAddStr =
  translate ( 'a XXX event may not be added to your calendar' );
  $row = dbi_fetch_row ( $res );
  dbi_free_result ( $res );
  if ( ! $row )
    exit;

  if ( ! $is_my_event ) {
    if ( $row[0] == 'C' && ! $is_assistant && ! $is_nonuser_admin ) {
      // Assistants are allowed to see confidential stuff.
      $is_private = true;
      echo str_replace ( 'XXX', translate ( 'confidential' ), $mayNotAddStr );
      exit;
    } else
    if ( $row[0] == 'R' ) {
      $is_private = true;
      echo str_replace ( 'XXX', translate ( 'private' ), $mayNotAddStr );
      exit;
    }
    // A public event on another user's calendar still requires view
    // authorization; adding yourself as a participant would otherwise bypass
    // the calendar's view policy.
    $acc = $row[1] !== WEBCAL_NO_OWNER
      ? access_user_calendar ( 'view', $row[1], '', $row[2], $row[0] ) : 0;
    if ( ! $is_admin && ( ! calendar_grant_allows( $acc ) || calendar_has_time_only_access( $row[1] ) ) ) {
      echo print_not_auth();
      exit;
    }
  }
  // Add the event.
  if ( $readonly == 'N' && ! $is_my_event && ! $is_private ) {
    if ( ! dbi_execute ( 'INSERT INTO webcal_entry_user ( cal_id, cal_login, cal_status ) VALUES
( ?, ?, ? )', [$id, $login, 'A'] ) )
      $error = str_replace ( 'XXX', dbi_error(),
        translate ( 'Error adding event XXX.' ) );
  }
}

send_to_preferred_view();
exit;

?>
