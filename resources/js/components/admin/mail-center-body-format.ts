export function emailLink(value: string): string | null {
  const destination = value.trim();
  if (!/^https?:\/\//i.test(destination) || /[\s<>\\]/.test(destination) || !URL.canParse(destination)) return null;
  const url = new URL(destination);
  return url.username || url.password ? null : url.href;
}

export function richTextFromPlain(text: string): string {
  if (!text) return '';
  return text.split('\n').map(line => '<p>' + line.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;') + '</p>').join('');
}

export function plainTextFromRich(html: string): string {
  const fragment = document.createElement('template');
  fragment.innerHTML = html.replace(/<(?:br\b[^>]*|\/(?:p|h[1-6]|li|pre|blockquote))>/gi, '$&\n');
  return fragment.content.textContent?.trimEnd() ?? '';
}
