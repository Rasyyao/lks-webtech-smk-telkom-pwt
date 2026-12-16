const ANSI_REGEX = /\x1B\[[0-9;]*[A-Za-z]/g;

export function sanitizeMessage(input, maxLength = 500) {
  if (input === null || input === undefined) {
    return null;
  }

  let text = String(input)
    .replace(ANSI_REGEX, '')
    .replace(/\r\n/g, '\n');

  // Drop stack trace lines
  text = text
    .split('\n')
    .filter((line) => !/^\s*(at\s+|#\d+\s+|Stack trace:)/i.test(line))
    .join('\n');

  // Strip absolute Unix and Windows file paths
  text = text
    .replace(/(?:\/[A-Za-z0-9._-]+){2,}/g, '[path]')
    .replace(/[A-Za-z]:\\[^\s'"]+/g, '[path]')
    .replace(/\s+/g, ' ')
    .trim();

  if (text.length > maxLength) {
    text = `${text.slice(0, maxLength - 3)}...`;
  }

  return text === '' ? null : text;
}
