<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site_extras.php';

/**
 * Regression tests for stored XSS through an unterminated tag.
 *
 * With ALLOW_HTML_DESCRIPTION on (the default), descriptions and comments were
 * only passed to sanitize_html() when they contained both '<' and '>'. A value
 * such as "<svg/onload=alert(1) " has no '>' of its own, so it was emitted raw
 * and the browser closed the tag with the '>' of the markup that followed.
 *
 * @covers ::format_rich_text
 */
final class DescriptionFormatTest extends TestCase
{
  /** @dataProvider unterminatedTags */
  public function test_unterminated_tag_cannot_open_an_element(string $text): void
  {
    foreach ([true, false] as $linkify) {
      $out = format_rich_text($text, $linkify);
      $dom = new DOMDocument();
      @$dom->loadHTML('<div id="t">' . $out . '</div><p>after</p>');
      foreach ($dom->getElementsByTagName('*') as $element) {
        self::assertContains($element->nodeName,
          ['html', 'body', 'div', 'p', 'br', 'a'], $out);
        foreach ($element->attributes as $attribute) {
          self::assertContains($attribute->name, ['id', 'href'], $out);
        }
      }
    }
  }

  public static function unterminatedTags(): array
  {
    return [
      'svg onload' => ['<svg/onload=alert(1) '],
      'img onerror' => ['<img src=x onerror=alert(1) '],
      'after text' => ["hello\n<svg onload=alert(1)//"],
      'url inside' => ['<a onclick=alert(1) href=https://example.com/x '],
    ];
  }

  public function test_complete_html_is_sanitized(): void
  {
    $out = format_rich_text('<b>ok</b><svg onload="alert(1)"></svg><img src=x onerror=alert(1) ');
    self::assertStringContainsString('<b>ok</b>', $out);
    self::assertStringNotContainsString('onload', $out);
    self::assertStringNotContainsString('onerror', $out);
  }

  public function test_plain_text_is_preserved(): void
  {
    self::assertSame("a &lt; b<br />\nc &amp; d", format_rich_text("a < b\nc &amp; d"));
    self::assertSame('x > y', format_rich_text('x > y'));
    self::assertSame('', format_rich_text(null));
  }

  public function test_urls_are_linked_only_on_request(): void
  {
    $url = 'see https://example.com/a';
    self::assertStringContainsString('<a href="https://example.com/a">',
      format_rich_text($url, true));
    self::assertSame($url, format_rich_text($url));
  }

  /** @dataProvider renderers */
  public function test_renderers_use_the_shared_formatter(string $file, int $uses): void
  {
    $src = file_get_contents(__DIR__ . '/../' . $file);
    self::assertGreaterThanOrEqual($uses, substr_count($src, 'format_rich_text ('));
    self::assertDoesNotMatchRegularExpression(
      "/strstr \\( \\$\\w+, '<' \\) && strstr/", $src,
      "$file must not decide for itself whether text is safe to emit.");
  }

  public static function renderers(): array
  {
    return [
      'event and comments' => ['view_entry.php', 2],
      'popup' => ['includes/functions.php', 1],
      'report' => ['report.php', 1],
    ];
  }

  public function test_event_names_are_escaped_in_conflicts_and_minical(): void
  {
    $src = file_get_contents(__DIR__ . '/../includes/functions.php');
    self::assertStringNotContainsString("'\">' . \$row[3] . '</a>'", $src);
    self::assertStringNotContainsString("'\">' . \$row->getName() . '</a>'", $src);
    self::assertStringNotContainsString("title=\"' . \$title . '\"'", $src);
    self::assertStringNotContainsString(
      "\$conflicts .= \$GLOBALS['conflict_fullname']", $src);
  }

  public function test_site_extra_values_are_escaped(): void
  {
    $saved = $GLOBALS['site_extras'] ?? null;
    $GLOBALS['site_extras'] = [
      ['note', 'Note', EXTRA_TEXT, '', '', 0],
      ['link', 'Link', EXTRA_URL, '', '', 0],
    ];
    $evil = '<svg onload=alert(1)>';
    $out = format_site_extras([
      'note' => ['cal_name' => 'note', 'cal_data' => $evil],
      'link' => ['cal_name' => 'link', 'cal_data' => $evil],
    ]);
    $GLOBALS['site_extras'] = $saved;
    self::assertSame('&lt;svg onload=alert(1)&gt;', $out['note']['data']);
    self::assertSame('&lt;svg onload=alert(1)&gt;', $out['link']['data']);
  }

  public function test_activity_feed_never_emits_raw_descriptions(): void
  {
    $src = file_get_contents(__DIR__ . '/../rss_activity_log.php');
    self::assertStringContainsString(
      "'<![CDATA[' . cdata_escape ( \$l_description ) . ']]>'", $src);
    self::assertStringNotContainsString('ALLOW_HTML_DESCRIPTION', $src);
  }
}
