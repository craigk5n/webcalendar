<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/functions.php';

/**
 * layers_ajax.php accepted any login as a layer source, so a user could
 * overlay a calendar that groups or User Access Control hid from them.
 *
 * @covers ::layer_source_is_allowed
 */
final class LayerSourceAuthTest extends TestCase
{
  public function test_only_listed_calendars_are_allowed(): void
  {
    $users = [['cal_login' => 'bob'], ['cal_login' => '_NUC_room']];
    self::assertTrue(layer_source_is_allowed('bob', $users));
    self::assertTrue(layer_source_is_allowed('_NUC_room', $users));
    self::assertFalse(layer_source_is_allowed('mallory', $users));
    self::assertFalse(layer_source_is_allowed('', $users));
    self::assertFalse(layer_source_is_allowed('bob', []));
  }

  public function test_numeric_logins_are_compared_as_strings(): void
  {
    self::assertFalse(layer_source_is_allowed('1e1', [['cal_login' => '10']]));
    self::assertTrue(layer_source_is_allowed('10', [['cal_login' => '10']]));
  }

  public function test_save_checks_the_source_before_writing(): void
  {
    $src = file_get_contents(__DIR__ . '/../layers_ajax.php');
    $check = strpos($src, 'layer_source_is_allowed (');
    self::assertNotFalse($check);
    self::assertLessThan(strpos($src, 'save_layer ( $layer_user'), $check);
  }

  public function test_dialog_and_handler_share_one_list(): void
  {
    foreach (['layers.php', 'layers_ajax.php'] as $file) {
      self::assertStringContainsString('get_layer_sources',
        file_get_contents(__DIR__ . '/../' . $file), $file);
    }
  }

  public function test_uac_is_enforced_when_layers_are_loaded(): void
  {
    $src = file_get_contents(__DIR__ . '/../includes/functions.php');
    self::assertMatchesRegularExpression(
      '/function load_user_layers.*?access_user_calendar \( \'view\', \$row\[1\], \$user \)/s',
      $src);
  }
}
