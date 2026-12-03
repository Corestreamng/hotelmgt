import { getImage } from '@/config/images';
import clsx from 'clsx';

interface HotelImageProps {
  imageKey: string;
  alt?: string;
  className?: string;
  priority?: boolean;
}

export function HotelImage({ imageKey, alt, className, priority = false }: HotelImageProps) {
  const asset = getImage(imageKey);
  return (
    <img
      src={asset.src}
      alt={alt ?? asset.alt}
      width={asset.width}
      height={asset.height}
      loading={priority ? 'eager' : 'lazy'}
      {...({ fetchpriority: priority ? 'high' : 'auto' } as Record<string, string>)}
      className={clsx('object-cover', className)}
    />
  );
}
