/// Turns the API's rich-text HTML (`product.description`) into plain text
/// with paragraph breaks and "• " bullets. No HTML renderer is bundled; product
/// descriptions are simple `<p>`/`<ul>` markup.
String htmlToPlainText(String? html) {
  if (html == null || html.trim().isEmpty) return '';
  var s = html.replaceAll(RegExp(r'\r\n?'), '\n');
  s = s.replaceAll(RegExp(r'<(script|style)[^>]*>.*?</\1>', caseSensitive: false, dotAll: true), '');
  s = s.replaceAll(RegExp(r'<br\s*/?>', caseSensitive: false), '\n');
  s = s.replaceAll(RegExp(r'<li[^>]*>', caseSensitive: false), '\n• ');
  s = s.replaceAll(RegExp(r'</(p|div|h[1-6]|ul|ol|tr|table)>', caseSensitive: false), '\n');
  s = s.replaceAll(RegExp(r'</li>', caseSensitive: false), '');
  s = s.replaceAll(RegExp(r'<[^>]+>'), '');
  const entities = {
    '&nbsp;': ' ',
    '&amp;': '&',
    '&lt;': '<',
    '&gt;': '>',
    '&quot;': '"',
    '&#39;': "'",
    '&apos;': "'",
    '&ndash;': '–',
    '&mdash;': '—',
    '&hellip;': '…',
  };
  entities.forEach((k, v) => s = s.replaceAll(k, v));
  s = s.replaceAllMapped(RegExp(r'&#(\d+);'), (m) => String.fromCharCode(int.parse(m[1]!)));
  s = s.split('\n').map((l) => l.replaceAll(RegExp(r'[ \t]+'), ' ').trim()).join('\n');
  return s.replaceAll(RegExp(r'\n{3,}'), '\n\n').trim();
}
