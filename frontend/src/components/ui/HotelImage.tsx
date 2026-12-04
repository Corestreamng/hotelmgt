import { getImage } from '@/config/images';
import { usePublicOverview } from '@/lib/cms';
import clsx from 'clsx';

interface HotelImageProps {
  imageKey: string;
  alt?: string;
  className?: string;
  priority?: boolean;
}

export function HotelImage({ imageKey, alt, className, priority = false }: HotelImageProps) {
  const { data } = usePublicOverview();
  const cmsAsset = data?.cms_media?.[imageKey];
  const fallback = getImage(imageKey);
  const src = cmsAsset?.src ?? fallback.src;
  const resolvedAlt = alt ?? cmsAsset?.alt ?? fallback.alt;
  const width = cmsAsset?.width ?? fallback.width;
  const height = cmsAsset?.height ?? fallback.height;

  return (
    <img
      src={src}
      alt={resolvedAlt}
      width={width}
      height={height}
      loading={priority ? 'eager' : 'lazy'}
      {...({ fetchpriority: priority ? 'high' : 'auto' } as Record<string, string>)}
      className={clsx('object-cover', className)}
    />
  );
}
