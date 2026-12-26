<?php
require_once 'includes/init.php';
// Is this user allowed to search the calendars of other users?
$show_others = false; // show "Advanced Search"

if ($single_user == 'Y') {
  $show_others = false;
}

if ($is_admin) {
  $show_others = true;
} else if (access_is_enabled()) {
  $show_others = access_can_access_function(ACCESS_ADVANCED_SEARCH);
} else if (
  $login != '__public__' && !$is_nonuser && !empty($ALLOW_VIEW_OTHER)
  && $ALLOW_VIEW_OTHER == 'Y'
) {
  $show_others = true;
} else if (
  $login == '__public__' && !empty($PUBLIC_ACCESS_OTHERS)
  && $PUBLIC_ACCESS_OTHERS == 'Y'
) {
  $show_others = true;
}

$show_advanced = getValue('adv', '[01]');
$show_advanced = $show_advanced == '1' ? '1' : '0';
$avdStyle = ['hidden', 'visible'];
if (
  access_is_enabled()
  && !access_can_access_function(ACCESS_ADVANCED_SEARCH)
)
  $show_advanced = false;

load_user_categories();
$selected = ' selected ';

$advSearchStr = translate('Advanced Search');
$searchStr    = translate('Search');
$INC = [];

$INC[] = 'js/bootstrap-autocomplete.js';

if ($show_advanced) {
  $INC[] = 'js/translate.js.php';
  $INC[] = 'js/visible.js/true';
}

$INC[] = 'js/search.js/true';

print_header ( $INC, '', 'onload="toggleDateRange();"' );
?>
<h2><?php echo ($show_advanced ? $advSearchStr : $searchStr);?></h2>

<form action="search_handler.php" method="GET" id="searchformentry" name="searchformentry" style="margin-left: 13px;">

  <input type="hidden" name="advanced" value="<?php echo $show_advanced ? '1' : '0';?>">
  <table class="table table-responsive">
    <tr>
      <td><label for="keywordsadv"><?php etranslate('Keywords');?>:&nbsp;</label></td>
      <td><input class="form-control basicAutoComplete" id="querytext" autocomplete="off" type="text" name="keywords" id="keywordsadv" size="30">&nbsp;
        <?php etranslate( 'Enter % for all entries' );?></td>
  </tr>

<?php
if (is_array($categories) && $show_advanced) {
  echo '
        <tr id="catfilter" style="visibility:' . $avdStyle[$show_advanced]
   . ';">
          <td><label for="cat_filter" class="colon">' . translate( 'Categories' )
   . ':</label></td>
          <td>
            <select class="form-control" name="cat_filter" id="cat_filter">
              <option value=""' . $selected . '>' . translate( 'All' )
   . '</option>';

  foreach ($categories as $K => $V) {
    if ($K > 0 ) {
      echo '<option value="' . $K . '">' . htmlentities ( $V['cat_name'] ) . '</option>';
    }
  }

  echo '</select></td></tr>';
}
if (count($site_extras) > 0) {
  echo '<tr id="extrafilter" style="visibility:' . $avdStyle[$show_advanced]
   . ';">
          <td><label for="extra_filter" class="colon">'
   . translate( 'Include' ) . '<br>' . translate( 'Site Extras' )
   . '</label></td>
          <td><input type="checkbox" name="extra_filter" value="Y">
          </td></tr>';
}
if ($show_advanced) {
  $startDateYmd = date ( 'Ymd', time() - 7776000 ); // 90 days ago
  $endDateYmd = date ( 'Y-m-d', time() + 7776000 ); // 90 days from now
  echo '<tr id="datefilter">
          <td><label for="date_filter" class="colon">' . translate('Filter by Date')
   . ':</label></td>
          <td>
            <select class="form-control" name="date_filter" id="date_filter" onchange="toggleDateRange()">
              <option value="0"' . $selected . '>' . translate( 'All Dates' )
   . '</option>
              <option value="1">' . translate( 'Past' ) . '</option>
              <option value="2">' . translate( 'Upcoming' ) . '</option>
              <option value="3">' . translate( 'Range' ) . '</option>
            </select>
          </td>
        </tr>
        <tr id="startDate">
          <td>&nbsp;&nbsp;<label class="colon">' . translate( 'Start date' )
   . '</label></td>
          <td>'
   . datesel_Print( 'from_', $startDateYmd ) . '
          </td>
        </tr>
        <tr id="endDate">
          <td>&nbsp;&nbsp;<label class="colon">' . translate( 'End date' )
   . '</label></td>
          <td>'
   . datesel_Print( 'until_', $endDateYmd ) . '
          </td>
        </tr>';
}
if ($show_others) {
  $users = get_my_users('', 'view');
  // Get non-user calendars (if enabled)
  if (!empty($NONUSER_ENABLED) && $NONUSER_ENABLED == 'Y') {
    $nonusers = get_my_nonusers($login, true, 'view');
    $users = (!empty($NONUSER_AT_TOP) && $NONUSER_AT_TOP == 'Y'
    ? array_merge($nonusers, $users)
      : array_merge($users, $nonusers));
  }
  $cnt = count( $users );
  if ($cnt > 50)
    $size = 15;
  elseif ($cnt > 10)
    $size = 10;
  else
    $size = $cnt;

  if (! $show_advanced) {
    echo '<tr id="advlink"><td colspan="2"><a' 
      . ' href="search.php?adv=1">'
      . $advSearchStr . '</a></td></tr>';
  }
  echo '<tr  id="adv" style="visibility:' . $avdStyle[$show_advanced]
   . ';">
          <td class="aligntop"><label for="usersadv">'
   . translate( 'Users' ) . ':&nbsp;</label></td>
          <td>
            <select class="form-control" name="users[]" id="usersadv" size="' . $size
   . '" multiple>';

  for( $i = 0; $i < $cnt; $i++ ) {
    echo '
              <option value="' . $users[$i]['cal_login'] . '"'
     . ( $users[$i]['cal_login'] == $login ? ' selected' : '' )
     . '>' . htmlspecialchars ( $users[$i]['cal_fullname'], ENT_QUOTES ) . '</option>';
  }

  echo '</select>'
    . ( $GROUPS_ENABLED === 'Y'
      ? '<button type="button" onclick="selectUsers()">'
        . translate ( 'Select' ) . '...</button>' : '' ) . '
          </td>
        </tr>';
}
echo '</table><button class="btn btn-primary" type="submit">'
  . $searchStr . '</button></form>';
?>

<script>
// bootstrap-autocomplete.js is loaded with defer, so it is not there yet
// while the page is parsed. Deferred scripts run before DOMContentLoaded.
document.addEventListener('DOMContentLoaded', function () {
  // Custom resolver since our AJAX reply does not match the format the
  // autocomplete handler expects.
  $('#querytext').autoComplete({
    resolver: 'custom',
    // Matches are event names. The library inserts its default rendering
    // with .html(), so hand it escaped text instead.
    formatResult: function (item) {
      return { text: item, html: $('<div>').text(item).html() };
    },
    events: {
      search: function (qry, callback) {
        $.ajax('autocomplete_ajax.php', { data: { q: qry }, dataType: 'json' })
          .done(function (res) {
            callback(res && res.matches ? res.matches : []);
          });
      }
    }
  });
});
</script>

<?php
echo print_trailer ();
?>
