import { useQuery } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';

export interface CmsBlockDto {
  uuid: string;
  page_slug: string;
  section_key: string;
  eyebrow: string | null;
  title: string;
  subtitle: string | null;
  body: string | null;
  cta_label: string | null;
  cta_url: string | null;
  image_key: string | null;
  secondary_image_key: string | null;
  is_published: boolean;
}

export interface CmsCollectionItemDto {
  uuid: string;
  collection_type: 'offer' | 'experience' | 'spa_treatment' | 'event_venue' | 'gallery_photo' | 'team_member';
  slug: string;
  title: string;
  subtitle: string | null;
  category_label: string | null;
  description: string | null;
  price: string | null;
  duration_label: string | null;
  capacity_label: string | null;
  badge_or_code: string | null;
  image_key: string;
  sort_order: number;
  is_published: boolean;
}

export interface CmsMediaEntryDto {
  src: string;
  alt: string;
  width: number;
  height: number;
  category?: string;
}

export interface PublicOverviewDto {
  room_types: Array<{
    id: number;
    uuid: string;
    slug: string;
    name: string;
    subtitle: string;
    description: string;
    size_sqm: number;
    max_adults: number;
    bed_configuration: string;
    base_rate: string;
    amenities: string[];
    image_keys: string[];
    is_featured: boolean;
  }>;
  outlets: Array<{
    uuid: string;
    slug: string;
    name: string;
    type: string;
    description: string;
    location: string;
    opening_hours: string;
    menu_items: Array<{
      uuid: string;
      category: string;
      name: string;
      description: string;
      price: string;
      dietary_tags: string[];
      image_key: string;
    }>;
  }>;
  reviews: Array<{
    uuid: string;
    overall_rating: number;
    comment: string;
    guest?: { first_name: string; last_name: string; vip_tier: string };
  }>;
  cms_blocks?: Record<string, CmsBlockDto>;
  cms_collections?: Record<string, CmsCollectionItemDto[]>;
  cms_media?: Record<string, CmsMediaEntryDto>;
}

export function usePublicOverview() {
  return useQuery({
    queryKey: ['public-overview'],
    queryFn: () => apiRequest<PublicOverviewDto>('/public/overview'),
    staleTime: 60_000,
  });
}
