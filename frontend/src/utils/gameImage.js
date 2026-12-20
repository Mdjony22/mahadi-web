export const GAME_IMAGE_PLACEHOLDER = '/images/game-placeholder.jpg';

/**
 * Normalize a game's thumbnail/logo URL for reliable, fast browser loading.
 */
export function resolveGameImageUrl(rawUrl) {
  const trimmed = String(rawUrl || '').trim();
  if (!trimmed || trimmed === 'null' || trimmed === 'undefined') {
    return GAME_IMAGE_PLACEHOLDER;
  }
  if (/^https?:\/\//i.test(trimmed)) {
    if (typeof window !== 'undefined' && window.location?.protocol === 'https:' && /^http:\/\//i.test(trimmed)) {
      return trimmed.replace(/^http:\/\//i, 'https://');
    }
    return trimmed;
  }
  return trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
}
