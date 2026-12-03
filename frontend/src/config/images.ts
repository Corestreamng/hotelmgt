export interface ImageAsset {
  src: string;
  alt: string;
  width: number;
  height: number;
  whereUsed: string;
}

const img = (file: string) => `/images/${file}`;
const brand = (file: string) => `/brand/${file}`;

export const IMAGES: Record<string, ImageAsset> = {
  // Brand & UI vector assets
  logo_primary: { src: brand('logo_primary.svg'), alt: 'Maison Aurelia wordmark', width: 268, height: 44, whereUsed: 'Public header & light navigation bars' },
  logo_light: { src: brand('logo_light.svg'), alt: 'Maison Aurelia ivory wordmark', width: 268, height: 44, whereUsed: 'Dark staff portals & footer' },
  favicon: { src: brand('favicon.svg'), alt: 'Maison Aurelia crest', width: 512, height: 512, whereUsed: 'Browser favicon' },
  location_map_static: { src: brand('location_map_static.svg'), alt: '14 Bourdillon Crescent Ikoyi architectural location map', width: 1600, height: 900, whereUsed: 'Location & contact section' },
  receipt_header: { src: brand('receipt_header.svg'), alt: 'Maison Aurelia official folio letterhead', width: 1200, height: 300, whereUsed: 'PDF receipts & folio statements' },
  email_header: { src: brand('email_header.svg'), alt: 'Maison Aurelia correspondence header', width: 1200, height: 300, whereUsed: 'Confirmation & pre-arrival emails' },
  empty_state_1: { src: brand('empty_state_1.svg'), alt: 'No stays scheduled', width: 800, height: 600, whereUsed: 'Guest portal empty stays' },
  empty_state_2: { src: brand('empty_state_2.svg'), alt: 'No active kitchen orders', width: 800, height: 600, whereUsed: 'Kitchen display empty queue' },
  empty_state_3: { src: brand('empty_state_3.svg'), alt: 'Suite engineering & housekeeping clear', width: 800, height: 600, whereUsed: 'Housekeeping & maintenance clear state' },
  empty_state_4: { src: brand('empty_state_4.svg'), alt: 'Folio ledger settled', width: 800, height: 600, whereUsed: 'Accounting & folio settled state' },

  // Hero & Architectural Photography
  hero_home: { src: img('hero_home.jpg'), alt: 'Maison Aurelia limestone courtyard and evening pool', width: 1920, height: 1080, whereUsed: 'Home hero banner' },
  hero_video_poster: { src: img('hero_home.jpg'), alt: 'Courtyard sanctuary at twilight', width: 1920, height: 1080, whereUsed: 'Editorial welcome frame' },
  rooms_hero: { src: img('room_suite.jpg'), alt: 'Hand-plastered limestone suite corridor', width: 1920, height: 1080, whereUsed: 'Rooms index header' },
  suites_hero: { src: img('room_terrace.jpg'), alt: 'Lagos Lagoon terrace residence', width: 1920, height: 1080, whereUsed: 'Suites showcase banner' },
  dining_hero: { src: img('dining_veranda.jpg'), alt: 'The Veranda dining room at twilight', width: 1920, height: 1080, whereUsed: 'Dining & bars header' },
  spa_hero: { src: img('spa_hero.jpg'), alt: 'Aurelia Botanical Spa thermal reflection pool', width: 1920, height: 1080, whereUsed: 'Thermal spa header' },
  events_hero: { src: img('ballroom_1.jpg'), alt: 'The Pavilion Ballroom with arched timber doors', width: 1920, height: 1080, whereUsed: 'Events & private salons header' },
  about_story: { src: img('hero_home.jpg'), alt: 'Courtyard limestone colonnade and olive grove', width: 1600, height: 1200, whereUsed: 'About story section' },
  auth_side: { src: img('hero_home.jpg'), alt: 'Maison Aurelia evening courtyard sanctuary', width: 1200, height: 1600, whereUsed: 'Portal sign-in side panel' },
  og_default: { src: img('hero_home.jpg'), alt: 'Maison Aurelia Ikoyi', width: 1200, height: 630, whereUsed: 'Open Graph sharing metadata' },

  // Courtyard Deluxe King
  room_deluxe_1: { src: img('room_deluxe.jpg'), alt: 'Courtyard Deluxe King Suite interior', width: 1600, height: 1067, whereUsed: 'Deluxe King primary view' },
  room_deluxe_2: { src: img('room_corner.jpg'), alt: 'Deluxe King linen seating alcove', width: 1600, height: 1067, whereUsed: 'Deluxe King sitting angle' },
  room_deluxe_3: { src: img('spa_hero.jpg'), alt: 'Deluxe King limestone soaking bath', width: 1600, height: 1067, whereUsed: 'Deluxe King bath ambiance' },
  room_deluxe_4: { src: img('hero_home.jpg'), alt: 'View onto the olive courtyard terrace', width: 1600, height: 1067, whereUsed: 'Deluxe King garden perspective' },
  room_deluxe_5: { src: img('dining_veranda.jpg'), alt: 'Morning espresso service in suite', width: 1600, height: 1067, whereUsed: 'Deluxe King in-suite detail' },

  // Lagoon Terrace King
  room_terrace_1: { src: img('room_terrace.jpg'), alt: 'Lagoon Terrace King sleeping pavilion and loggia', width: 1600, height: 1067, whereUsed: 'Terrace King primary view' },
  room_terrace_2: { src: img('room_corner.jpg'), alt: 'Lagoon Terrace timber salon', width: 1600, height: 1067, whereUsed: 'Terrace King salon view' },
  room_terrace_3: { src: img('hero_home.jpg'), alt: 'Sunset reflection across the water terrace', width: 1600, height: 1067, whereUsed: 'Terrace King twilight loggia' },
  room_terrace_4: { src: img('spa_hero.jpg'), alt: 'Travertine stone rain shower', width: 1600, height: 1067, whereUsed: 'Terrace King bath suite' },
  room_terrace_5: { src: img('amber_bar.jpg'), alt: 'Evening digestif service on the balcony', width: 1600, height: 1067, whereUsed: 'Terrace King evening detail' },

  // Aurelia Suite
  room_suite_1: { src: img('room_suite.jpg'), alt: 'Aurelia Suite living salon and dining library', width: 1600, height: 1067, whereUsed: 'Aurelia Suite primary view' },
  room_suite_2: { src: img('room_deluxe.jpg'), alt: 'Aurelia Suite private king bedroom', width: 1600, height: 1067, whereUsed: 'Aurelia Suite bedroom' },
  room_suite_3: { src: img('dining_veranda.jpg'), alt: 'Aurelia Suite private dining salon', width: 1600, height: 1067, whereUsed: 'Aurelia Suite dining area' },
  room_suite_4: { src: img('spa_hero.jpg'), alt: 'Aurelia Suite deep-soaking marble tub', width: 1600, height: 1067, whereUsed: 'Aurelia Suite bath sanctuary' },
  room_suite_5: { src: img('room_terrace.jpg'), alt: 'Aurelia Suite covered corner balcony', width: 1600, height: 1067, whereUsed: 'Aurelia Suite loggia' },

  // Corner Garden Suite
  room_corner_1: { src: img('room_corner.jpg'), alt: 'Corner Garden Suite dual-aspect travertine bedroom', width: 1600, height: 1067, whereUsed: 'Corner Suite primary view' },
  room_corner_2: { src: img('room_suite.jpg'), alt: 'Corner Garden dressing gallery and daybed', width: 1600, height: 1067, whereUsed: 'Corner Suite gallery' },
  room_corner_3: { src: img('hero_home.jpg'), alt: 'Private garden patio surrounded by palms', width: 1600, height: 1067, whereUsed: 'Corner Suite garden view' },
  room_corner_4: { src: img('spa_hero.jpg'), alt: 'Hand-carved stone vessel sink suite', width: 1600, height: 1067, whereUsed: 'Corner Suite bath' },
  room_corner_5: { src: img('room_deluxe.jpg'), alt: 'Reading nook in morning Ikoyi light', width: 1600, height: 1067, whereUsed: 'Corner Suite morning study' },

  // The Penthouse Residence
  room_penthouse_1: { src: img('room_penthouse.jpg'), alt: 'The Penthouse Residence panoramic Ikoyi skyline salon', width: 1600, height: 1067, whereUsed: 'Penthouse primary view' },
  room_penthouse_2: { src: img('room_suite.jpg'), alt: 'Penthouse private dining terrace & pantry', width: 1600, height: 1067, whereUsed: 'Penthouse dining gallery' },
  room_penthouse_3: { src: img('room_terrace.jpg'), alt: 'Penthouse primary bedroom overlooking Lagos Lagoon', width: 1600, height: 1067, whereUsed: 'Penthouse master bedroom' },
  room_penthouse_4: { src: img('spa_hero.jpg'), alt: 'Penthouse private thermal plunge sanctuary', width: 1600, height: 1067, whereUsed: 'Penthouse wellness suite' },
  room_penthouse_5: { src: img('amber_bar.jpg'), alt: 'Penthouse private cellar cabinet and study', width: 1600, height: 1067, whereUsed: 'Penthouse library bar' },

  // Dining, Bar & Culinary
  restaurant_1: { src: img('restaurant_1.jpg'), alt: 'Line-caught sea bass with saffron mousseline', width: 1600, height: 1067, whereUsed: 'Culinary showcase & seafood plates' },
  restaurant_2: { src: img('dining_veranda.jpg'), alt: 'The Veranda limestone dining room', width: 1600, height: 1067, whereUsed: 'The Veranda evening service' },
  restaurant_3: { src: img('restaurant_1.jpg'), alt: 'Open hearth seasonal plating', width: 1600, height: 1067, whereUsed: 'Chef tasting course' },
  restaurant_4: { src: img('dining_veranda.jpg'), alt: 'Breakfast conservatory & pastry table', width: 1600, height: 1067, whereUsed: 'Morning breakfast service' },
  bar_1: { src: img('amber_bar.jpg'), alt: 'Amber Cellar & Bar backlit onyx counter', width: 1600, height: 1067, whereUsed: 'Amber Bar primary view' },
  bar_2: { src: img('amber_bar.jpg'), alt: 'Botanical infusions and rare spirits library', width: 1600, height: 1067, whereUsed: 'Amber Bar tasting flights' },

  // Thermal Spa & Wellness
  spa_1: { src: img('spa_hero.jpg'), alt: 'Indoor thermal limestone reflection pool', width: 1600, height: 1067, whereUsed: 'Thermal circuit' },
  spa_2: { src: img('room_corner.jpg'), alt: 'Candlelit botanical treatment pavilion', width: 1600, height: 1067, whereUsed: 'Treatment suites' },
  spa_3: { src: img('spa_hero.jpg'), alt: 'Cedarwood sauna and hammam steam room', width: 1600, height: 1067, whereUsed: 'Sauna & hammam' },
  spa_4: { src: img('hero_home.jpg'), alt: 'Shaded courtyard tea lounge after treatment', width: 1600, height: 1067, whereUsed: 'Post-treatment tea sanctuary' },

  // Events & Private Salons
  ballroom_1: { src: img('ballroom_1.jpg'), alt: 'The Pavilion Ballroom with vaulted timber ceiling', width: 1600, height: 1067, whereUsed: 'Pavilion Ballroom main setup' },
  ballroom_2: { src: img('dining_veranda.jpg'), alt: 'Garden Pavilion evening gala reception', width: 1600, height: 1067, whereUsed: 'Gala & banquet styling' },
  ballroom_3: { src: img('ballroom_1.jpg'), alt: 'Sunlit arched terrace wedding ceremony', width: 1600, height: 1067, whereUsed: 'Ceremony configuration' },
  meeting_1: { src: img('room_penthouse.jpg'), alt: 'The Bourdillon Boardroom private salon', width: 1600, height: 1067, whereUsed: 'Executive boardroom' },
  meeting_2: { src: img('room_suite.jpg'), alt: 'Private Diplomatic Lounge', width: 1600, height: 1067, whereUsed: 'Diplomatic breakouts' },

  // Editorial Experiences, Offers & Gallery
  offer_1: { src: img('room_penthouse.jpg'), alt: 'Three-night Ikoyi residence escape', width: 1200, height: 800, whereUsed: 'Long stay seasonal offer' },
  offer_2: { src: img('spa_hero.jpg'), alt: 'Thermal sanctuary wellness retreat', width: 1200, height: 800, whereUsed: 'Spa immersion offer' },
  offer_3: { src: img('dining_veranda.jpg'), alt: 'Tasting table & Amber cellar pairing', width: 1200, height: 800, whereUsed: 'Culinary offer' },
  experiences_1: { src: img('hero_home.jpg'), alt: 'Private lagoon dusk boat charter', width: 1200, height: 1600, whereUsed: 'Lagoon experience' },
  experiences_2: { src: img('dining_veranda.jpg'), alt: 'Artisanal cocoa & coffee cupping salon', width: 1200, height: 1600, whereUsed: 'Chef table experience' },
  experiences_3: { src: img('ballroom_1.jpg'), alt: 'Ikoyi private gallery walk', width: 1200, height: 1600, whereUsed: 'Curated art experience' },
  experiences_4: { src: img('spa_hero.jpg'), alt: 'Botanical oil apothecary blending', width: 1200, height: 1600, whereUsed: 'Apothecary workshop' },

  gallery_1: { src: img('hero_home.jpg'), alt: 'Evening reflection pool and limestone loggia', width: 1600, height: 1200, whereUsed: 'Architectural gallery' },
  gallery_2: { src: img('room_suite.jpg'), alt: 'Aurelia Suite sitting salon', width: 1600, height: 1200, whereUsed: 'Suites gallery' },
  gallery_3: { src: img('dining_veranda.jpg'), alt: 'The Veranda dining gallery', width: 1600, height: 1200, whereUsed: 'Dining gallery' },
  gallery_4: { src: img('spa_hero.jpg'), alt: 'Thermal bath silence hall', width: 1600, height: 1200, whereUsed: 'Wellness gallery' },
  gallery_5: { src: img('room_penthouse.jpg'), alt: 'Penthouse skyline salon', width: 1600, height: 1200, whereUsed: 'Penthouse gallery' },
  gallery_6: { src: img('amber_bar.jpg'), alt: 'Amber Cellar backlit onyx bar', width: 1600, height: 1200, whereUsed: 'Cellar gallery' },
  gallery_7: { src: img('room_terrace.jpg'), alt: 'Lagoon Terrace morning canopy', width: 1600, height: 1200, whereUsed: 'Terrace gallery' },
  gallery_8: { src: img('ballroom_1.jpg'), alt: 'The Pavilion Ballroom arched doors', width: 1600, height: 1200, whereUsed: 'Events gallery' },
  gallery_9: { src: img('restaurant_1.jpg'), alt: 'Line-caught sea bass plating', width: 1600, height: 1200, whereUsed: 'Culinary gallery' },
  gallery_10: { src: img('room_corner.jpg'), alt: 'Corner Garden travertine bedroom', width: 1600, height: 1200, whereUsed: 'Corner Suite gallery' },
  gallery_11: { src: img('room_deluxe.jpg'), alt: 'Courtyard Deluxe linen headboard', width: 1600, height: 1200, whereUsed: 'Deluxe gallery' },
  gallery_12: { src: img('hero_home.jpg'), alt: 'Moonlight courtyard colonnade', width: 1600, height: 1200, whereUsed: 'Nocturne gallery' },

  // Leadership & Avatars (clean architectural crest monograms)
  team_1: { src: brand('team_1.svg'), alt: 'Chidi Nwosu — General Manager', width: 1000, height: 1250, whereUsed: 'About page leadership' },
  team_2: { src: brand('team_2.svg'), alt: 'Tomi Adeyemi — Executive Chef', width: 1000, height: 1250, whereUsed: 'About page culinary leadership' },
  team_3: { src: brand('team_3.svg'), alt: 'Sade Okafor — Spa Director', width: 1000, height: 1250, whereUsed: 'About page wellness leadership' },
  team_4: { src: brand('team_4.svg'), alt: 'Kofi Mensah — Head Concierge', width: 1000, height: 1250, whereUsed: 'About page concierge leadership' },
  staff_avatar_1: { src: brand('staff_avatar_1.svg'), alt: 'Front Desk profile badge', width: 400, height: 400, whereUsed: 'Front desk staff badge' },
  staff_avatar_2: { src: brand('staff_avatar_2.svg'), alt: 'Housekeeping profile badge', width: 400, height: 400, whereUsed: 'Housekeeping staff badge' },
  staff_avatar_3: { src: brand('staff_avatar_3.svg'), alt: 'Restaurant profile badge', width: 400, height: 400, whereUsed: 'Restaurant staff badge' },
  staff_avatar_4: { src: brand('staff_avatar_4.svg'), alt: 'Management profile badge', width: 400, height: 400, whereUsed: 'Management staff badge' },
  avatar_default: { src: brand('avatar_default.svg'), alt: 'Guest crest avatar', width: 400, height: 400, whereUsed: 'Guest profile fallback' },
};

export function getImage(key?: string | null): ImageAsset {
  if (key && IMAGES[key]) {
    return IMAGES[key];
  }
  return IMAGES.hero_home;
}
