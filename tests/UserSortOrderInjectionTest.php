<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . "/../includes/functions.php";

/**
 * USER_SORT_ORDER was concatenated into ORDER BY clauses. pref.php stored
 * any pref_<NAME>, and load_user_preferences() assigned it to the global, so
 * any logged-in user could inject SQL with pref_USER_SORT_ORDER.
 *
 * Fixed twice: the setting is system-only (never stored or loaded as a user
 * preference), and every ORDER BY takes it through user_sort_order_sql(),
 * which only ever returns one of the two orders Admin > Settings offers.
 *
 * @covers ::user_sort_order_sql
 * @covers ::is_system_only_setting
 */
final class UserSortOrderInjectionTest extends TestCase
{
  private $saved;

  protected function setUp(): void
  {
    $this->saved = $GLOBALS['USER_SORT_ORDER'] ?? null;
  }

  protected function tearDown(): void
  {
    $GLOBALS['USER_SORT_ORDER'] = $this->saved;
  }

  public function test_user_sort_order_is_system_only(): void
  {
    self::assertTrue(is_system_only_setting('USER_SORT_ORDER'));
  }

  /** @dataProvider orders */
  public function test_only_known_orders_reach_sql(?string $value, string $expected): void
  {
    $GLOBALS['USER_SORT_ORDER'] = $value;
    self::assertSame($expected, user_sort_order_sql());
  }

  public static function orders(): array
  {
    return [
      'last first' => ['cal_lastname, cal_firstname', 'cal_lastname, cal_firstname'],
      'first last' => ['cal_firstname, cal_lastname', 'cal_firstname, cal_lastname'],
      'empty' => ['', 'cal_lastname, cal_firstname'],
      'unset' => [null, 'cal_lastname, cal_firstname'],
      'injection' => ['(SELECT CASE WHEN 1=1 THEN cal_login END)',
        'cal_lastname, cal_firstname'],
      'trailing payload' => ['cal_firstname, cal_lastname; DROP TABLE webcal_user',
        'cal_lastname, cal_firstname'],
    ];
  }

  /** @dataProvider sinkFiles */
  public function test_no_raw_interpolation_into_sql(string $file): void
  {
    $src = file_get_contents(__DIR__ . '/../' . $file);
    self::assertDoesNotMatchRegularExpression(
      '/"\$USER_SORT_ORDER/',
      $src,
      "$file must build ORDER BY through user_sort_order_sql()."
    );
  }

  public static function sinkFiles(): array
  {
    return [['includes/functions.php'], ['includes/user.php'],
      ['includes/user-imap.php'], ['includes/user-nis.php']];
  }
}
