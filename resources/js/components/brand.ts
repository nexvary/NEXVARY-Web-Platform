import { usePage } from '@inertiajs/react';

export type BrandProfile = { enabled: boolean; name: string; logo: string; origin?: string; email?: string };
export function useBrand(): BrandProfile {
  return usePage<{ brand?: BrandProfile }>().props.brand ?? { enabled: false, name: 'NEXVARY', logo: '/assets/corporate/seal-nav.webp' };
}
