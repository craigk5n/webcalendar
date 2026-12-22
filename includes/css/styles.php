<?php
/**
 * WebCalendar dynamic CSS styles.
 *
 *                         HOW TO READ THIS DOCUMENT
 *
 * There are two main parts to every CSS style: 'selector' & 'declaration'.
 *   EXAMPLE:
 *     body {
 *       color: red;
 *     }
 * The selector in the example above is 'body',
 * while its declaration is 'color: red;'.
 * Each declaration has two parts: 'property' & 'value'.
 *
 * In the example above, there is only one declaration ("color: red;").
 * For that declaration, the PROPERTY is "color" and the VALUE is "red".
 *
 * NOTE: Each property must be followed by a colon (:),
 *       and each value must be followed by a semi-colon (;).
 *
 * Each selector can contain multiple declarations.
 *   EXAMPLE:
 *     body {
 *       background: black;
 *       color: red;
 *       font-size: 12px;
 *     }
 * In the example above, there are three declarations:
 *   background: black;
 *   color: red;
 *   font-size: 12px;
 *
 * NOTE: The declarations for a given style must be contained
 *       within curly brackets ({ }).
 *
 *                  PHP VARIABLES USED TO STYLE WEBCALENDAR
 *
 * BGCOLOR      - background-color for the page
 * CELLBG       - background-color for normal cells
 *                (not weekends, today, or any other types of cells)
 * FONTS        - default font-family
 * H2COLOR      - text color for text within h2 tags
 * MYEVENTS     - text color for users' events
 * OTHERMONTHBG - background-color for cells that belong to other month
 * POPUP_BG     - background-color for event popups
 * POPUP_FG     - text color for event popups
 * TABLEBG      - background-color for tables
 *                (typically used when the table also has cellspacing,
 *                thereby creating a border effect)
 * TEXTCOLOR    - default text color
 * THBG         - background-color for table headers
 * THFG         - text color for table headers
 * TODAYCELLBG  - background-color for cells that make up today's date
 * WEEKENDBG    - background-color for cells that make up the weekend
 *
 *           SOME OF THE CSS IDS AND CLASSES USED IN WEBCALENDAR
 *
 * NOTE: If selectors are kept sorted from lowest to highest specificity,
 *       so html tags first, then classes then ids,
 *       the need for "!important" is greatly reduced.
 *
 *  a                    - links that don't have a specific class must be
 *                         defined BEFORE all other link-related classes for
 *                         those classes to work.
 *  img.color            - transparent images used for visual color-selection
 *  img.help             - question mark img linking to help sections
 *
 *  .dayofmonth          - numerical date links in main calendars
 *  .dayofmonth:hover    - numerical date links in main calendars on hover
 *
 *  .entry               - links to entries/events
 *  .layerentry          - links to entries/events on layers
 *  .unapprovedentry     - links to unapproved entries/events
 *
 *  .entry img
 *  .layerentry img
 *  .unapprovedentry img - event (or bullet) icon;
 *                         NOTE: must be defined AFTER the .entry, .layerentry,
 *                         and .unapprovedentry classes.
 *  .main                - most display pages use this for calendar content
 *  .main td.hasevents   - only use HASEVENTSBG if it differs from CELLBG
 *  .minical             - styles for minicalendars
 *  .minical caption     - really big number above the minicalendar in day.php
 *  .minical th          - formats the day name (i.e. Sun, Mon, etc) in minicals
 *  .minitask            - table appearing in small task window
 *  .new                 - new event icon (i.e. '+' symbol)
 *  .next img            - right arrow images
 *  .prev img            - left arrow images
 *  .printer             - printer-friendly links
 *  .standard            - standard table mainly in prefs.php & admin.php
 *  .weeknumber          - week number in monthview & such
 *
 *  #programname         - link to webcalendar site
 *                         NOTE: modifying this can make this link disappear
 *  #viewd .main th      - participants cell
 *  #year.minical        - contains ALL months
 *                         NOTE: display: block; here
 *                         keeps the caption vertically close to the day names
 *
 * display: none; is unhidden by includes/css/print_styles.css
 * for printer-friendly pages and where else needed.
 *
 *                            PHP FUNCTION CALLS
 * A special function, background_css(), will allow the dynamic creation of
 * gradient images to be used for the background of that selector. The image
 * file will be created and cached (if enabled) for faster processing and the
 * url will be returned for inclusion into the final CSS file.
 *   Example: background_css( $GLOBALS['CELLBG'], 50 );
 *   Yields : background: #FFFFFF url( images/cache/FFFFFF-50.png ) repeat-x;
 *
 *                          CSS CACHING AND VIEWING
 * A caching scheme has been implemented to improve performance and reduce
 * download payloads. This file is now called from a helper file called
 * 'css_cacher.php'. Its function is to control cache expiration and compress
 * the data if possible.
 *
 * To view the current CSS definitions from your browser, simply run
 *   http://yourserver/css_cacher.php
 * The resulting file will contain the color and layout preferences for the
 * logged in user or the default values if not logged in.
 *
 * Each page in WebCalendar is assigned a unique ID. This unique ID is
 * determined by taking the name of the page & removing any underscores (_).
 *   Example: edit_entry.php
 *   Results: <body id="editentry">
 *
 * @author Craig Knudsen <cknudsen@cknudsen.com>
 * @copyright Craig Knudsen, <cknudsen@cknudsen.com>, http://k5n.us/webcalendar
 * @license https://gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL
 * @package WebCalendar
 */

defined( '_ISVALID' ) or die( 'You cannot access this file directly!' );

// Every value below comes from user preferences and is printed into CSS, so
// strip anything that could leave its declaration (see css_safe_value()).
foreach ( ['BGCOLOR', 'BGREPEAT', 'CAPTIONS', 'CELLBG', 'FONTS', 'H2COLOR',
  'HASEVENTSBG', 'MINICALFONT', 'MINICALWIDTH', 'MYEVENTS', 'OTHERMONTHBG',
  'POPUP_BG', 'POPUP_FG', 'TABLEBG', 'TEXTCOLOR', 'THBG', 'THFG',
  'TODAYCELLBG', 'WEEKENDBG', 'WEEKNUMBER'] as $cssPref ) {
  if ( isset ( $GLOBALS[$cssPref] ) )
    $GLOBALS[$cssPref] = css_safe_value ( $GLOBALS[$cssPref] );
}
if ( isset ( $GLOBALS['BGIMAGE'] ) )
  $GLOBALS['BGIMAGE'] = css_safe_url ( $GLOBALS['BGIMAGE'] );

/* CSS Variables (Custom Properties) are currently available in all modern browsers. Even IE > 9!

  See http://caniuse.com/#search=css%20variables
  and https://developer.mozilla.org/en-US/docs/Web/CSS/Using_CSS_variables

  So, as long as this file, "styles.php" with PHP variables, gets called before
  "styles.css" they should all work. Allowing "styles.css" to cache without the
  need to go through "css_cacher.php".
 */

/* TODO: Move the rest of the selectors that don't need php to "styles.css". */

/* ":root" matches top-level; USUALLY "html". */
/* Leave font-size as "px" here and "rem" should scale properly everywhere else. */
?>
:root {
  --def-font-size: 16px;
  --def-font-family: sans-serif;

  --box-default-color: #888888;

  --bgcolor: <?php echo $GLOBALS['BGCOLOR']?>;
<?php if ( ! empty ( $GLOBALS['BGIMAGE'] ) ) { ?>
  --bgimage: <?php echo$GLOBALS['BGIMAGE']; ?>;
<?php } ?>
  --bgrepeat: <?php echo$GLOBALS['BGREPEAT']; ?>;
  --captions: <?php echo$GLOBALS['CAPTIONS']; ?>;
  --cellbg: <?php echo$GLOBALS['CELLBG']; ?>;
  --fonts: <?php echo$GLOBALS['FONTS']; ?>;
  --h2color: <?php echo$GLOBALS['H2COLOR']; ?>;
  --haseventsbg: <?php echo$GLOBALS['HASEVENTSBG']; ?>;
  --minicalfont: <?php echo empty($GLOBALS['MINICALFONT']) ? '11px' : $GLOBALS['MINICALFONT']; ?>;
  --minicalwidth: <?php echo empty($GLOBALS['MINICALWIDTH']) ? '160px' : $GLOBALS['MINICALWIDTH']; ?>;
  --myevents: <?php echo$GLOBALS['MYEVENTS']; ?>;
  --othermonthbg: <?php echo$GLOBALS['OTHERMONTHBG']; ?>;
  --popupfg: <?php echo$GLOBALS['POPUP_FG']; ?>;
  --popupbg: <?php echo$GLOBALS['POPUP_BG']; ?>;
  --tablebg: <?php echo$GLOBALS['TABLEBG']; ?>;
  --textcolor: <?php echo$GLOBALS['TEXTCOLOR']; ?>;
  --thbg: <?php echo$GLOBALS['THBG']; ?>;
  --thfg: <?php echo$GLOBALS['THFG']; ?>;
  --todaycellbg: <?php echo$GLOBALS['TODAYCELLBG']; ?>;
  --weekendbg: <?php echo$GLOBALS['WEEKENDBG']; ?>;
  --weeknumber: <?php echo$GLOBALS['WEEKNUMBER']; ?>;
}
<?php
// TODO: I think these two, among others, may be too specific.
// Do they really need "#month"?
// And, instead of IDs "#nextmonth" and "#prevmonth", would classes ".next" and ".prev" work?
if ( $DISPLAY_TASKS != 'Y' ) { ?>
#month #nextmonth {
  float: right;
}
#month #prevmonth {
  float: left;
}
<?php } ?>

#minicalendar table {
  width: <?php echo empty( $GLOBALS['MINICALWIDTH'] )
  ? '10em' : $GLOBALS['MINICALWIDTH']; ?>;
}

/* Only present when the date selectors are rendered below the calendar. */
#dateselector {
  border-top: 0.0625em solid var(--tablebg, <?php echo $GLOBALS['TABLEBG'];?>);
}

<?php if ( ! empty ( $GLOBALS['BGIMAGE'] ) ) { ?>
body {
  background-image: url( '<php echo $GLOBALS['BGIMAGE'];?>' );
  background-repeats: '<?php echo$GLOBALS['BGREPEAT'];?>' );
}
.popup {
  <?php echo background_css( $GLOBALS['POPUP_BG'], 200, '', 'popupbg' ); ?>
}
<?php } ?>
.main th,
.main th.weekend {
  <?php echo background_css( $GLOBALS['THBG'], 15, '', 'thbg' );?>
}
.main td {
  <?php echo background_css( $GLOBALS['CELLBG'], 100, '', 'cellbg' ); ?>
}
.main td.weekend {
  <?php echo background_css( $GLOBALS['WEEKENDBG'], 100, '', 'weekendbg' ); ?>
}
<?php if  ( $GLOBALS['HASEVENTSBG'] != $GLOBALS['CELLBG'] ) { ?>
.main td.hasevents {
  <?php echo background_css( $GLOBALS['HASEVENTSBG'], 100, '', 'haseventsbg' ); ?>
}
<?php } ?>
.main td.othermonth {
  <?php echo background_css( $GLOBALS['OTHERMONTHBG'], 100, '', 'othermonthbg' ); ?>
}
.main td.today, #datesel td #today {
  <?php echo background_css( $GLOBALS['TODAYCELLBG'], 100, '', 'todaycellbg' ); ?>
}
#admin .main td.weekcell,
#month .main td.weekcell,
#pref .main td.weekcell,
#viewl .main td.weekcell {
  <?php echo background_css( $GLOBALS['THBG'], 50, '', 'thbg' ); ?>
}
.glance td,
.note {
  <?php echo background_css( $GLOBALS['CELLBG'], 50, '', 'cellbg' );?>
}
#viewt .main th.weekend {
  <?php echo background_css( $GLOBALS['WEEKENDBG'], 15, '', 'weekendbg' );?>
}
#login table,
#register table {
  <?php echo background_css( $GLOBALS['CELLBG'], 200, '', 'cellbg' );?>
}
#securityAuditNotes {
  <?php echo background_css( $GLOBALS['CELLBG'], 150, '', 'cellbg' );?>
}
#viewt td.entry {
  <?php echo background_css( $GLOBALS['THBG'], 10, '', 'thbg' );?>
}
#minicalendar th,
#minicalendar td {
  font-size: <?php echo ( empty( $GLOBALS['MINICALFONT'] )
  ? '0.6875em' : $GLOBALS['MINICALFONT'] ); ?>;
}
<?php if ( $DISPLAY_WEEKENDS == 'N' ) { ?>
#viewt .main tr.weekend,
.main th.weekend,
.main td.weekend,
.minical th.weekend,
.minical td.weekend {
  display: none;
}
<?php } ?>

<?php
if ( $CATEGORIES_ENABLED === 'Y' ) {
  // Need to load user variables so that $is_admin is set before we load
  // categories.
  user_load_variables ( $user, '' );
  load_user_categories ();

  // Default color is $MYEVENTS.  Add a bogus array 'none' element for it.
  $categories['none'] = ['cat_color' => $MYEVENTS];
  foreach ( $categories as $catId => $cat ) {
    if ( $catId == 0 || $catId == -1 )
      continue;

    $color = css_safe_value ( $cat['cat_color'] );
    $fg = '#000000';

    if ( $catId < 0 )
      $catId = 0 - $catId;

    $rgb = [255, 255, 255];

    if ( ! empty ( $color ) ) {
      if ( preg_match ( "/#(.)(.)(.)(.)(.)(.)/", $color ) ) {
        $rgb = html2rgb ( $color );

        // If red+green+blue is less than 50%, then we will
        // assume this color is dark enough to use a white text foreground.
        if ( $rgb[0] + $rgb[1] + $rgb[2] < 384 ) {
          $fg = '#FFFFFF';
        }
      }
    // Gradient
      echo "#combo .cat_ {$catId} { background-color: $color; border: 1px outset $color; color: $fg }\n#month2 .cat_ {$catId} { color: $color }\n";
    }
  }
}
?>
