<?php

use PHPUnit\Framework\TestCase;

/**
 * Event names are user input. Pages that print them must escape them:
 * set_entry_cat.php printed cal_name raw, and the search autocomplete
 * dropdown inserts matches with jQuery .html().
 */
final class EventNameEscapingTest extends TestCase
{
  private static function source(string $file): string
  {
    return (string) file_get_contents(__DIR__ . '/../' . $file);
  }

  public function test_set_entry_cat_escapes_event_name(): void
  {
    $src = self::source('set_entry_cat.php');
    $this->assertDoesNotMatchRegularExpression(
      '/\$event_name\s*=\s*\$row\[0\]\s*;/', $src);
    $this->assertMatchesRegularExpression(
      '/\$event_name\s*=\s*htmlspecialchars\s*\(\s*\$row\[0\]\s*,\s*ENT_QUOTES/',
      $src);
  }

  public function test_search_autocomplete_renders_matches_as_text(): void
  {
    $src = self::source('search.php');
    $this->assertMatchesRegularExpression(
      '/formatResult:\s*function\s*\(\s*item\s*\)\s*\{\s*return\s*\{\s*text:\s*item,\s*html:\s*\$\(\'<div>\'\)\.text\(item\)\.html\(\)/',
      $src);
  }

  /**
   * bootstrap-autocomplete.js is a deferred script, and jQuery parses the
   * JSON reply itself. Calling autoComplete() inline, or JSON.parse() on the
   * reply, left the search box without suggestions.
   */
  public function test_search_autocomplete_waits_for_deferred_library(): void
  {
    $src = self::source('search.php');
    $this->assertMatchesRegularExpression(
      "/addEventListener\\(\\s*'DOMContentLoaded'[\\s\\S]*?\\.autoComplete\\(/",
      $src);
    $this->assertStringNotContainsString('JSON.parse(', $src);
  }

  /**
   * The hidden field sat outside PHP, so the page sent the literal text
   * "' . $show_advanced . '" and every search counted as advanced.
   */
  public function test_search_advanced_field_is_rendered_by_php(): void
  {
    $src = self::source('search.php');
    $this->assertStringNotContainsString(
      'value="\' . $show_advanced . \'"', $src);
    $this->assertStringContainsString(
      'name="advanced" value="<?php echo $show_advanced ? \'1\' : \'0\';?>"',
      $src);
  }
}
