export interface ImageAsset {
  src: string;
  alt: string;
  width: number;
  height: number;
  whereUsed: string;
  originalNeeded: string;
}

const p = (file: string) => `/placeholders/${file}`;

export const IMAGES: Record<string, ImageAsset> = {
  logo_primary: {
    src: p('logo_primary.svg'),
    alt: 'Maison Aurelia wordmark',
    width: 268,
    height: 44,
    whereUsed: 'Public header, receipts, booking confirmations',
    originalNeeded: 'Hotel logo (SVG), deep forest & champagne',
  },
  logo_light: {
    src: p('logo_light.svg'),
    alt: 'Maison Aurelia wordmark light',
    width: 268,
    height: 44,
    whereUsed: 'Footer, dark staff sidebar, hero overlay',
    originalNeeded: 'Hotel logo (SVG), warm ivory light version',
  },
  favicon: {
    src: p('favicon.svg'),
    alt: 'Maison Aurelia crest',
    width: 512,
    height: 512,
    whereUsed: 'Browser tab favicon',
    originalNeeded: '512 px square monogram favicon',
  },
  hero_home: {
    src: p('hero_home.svg'),
    alt: 'Maison Aurelia limestone courtyard and palm colonnade at dusk',
    width: 2400,
    height: 1400,
    whereUsed: 'Home page hero',
    originalNeeded: 'Exterior or lobby architecture, 2400 x 1400 px',
  },
  hero_video_poster: {
    src: p('hero_video_poster.svg'),
    alt: 'Quiet arrival atrium with warm limestone arches',
    width: 1920,
    height: 1080,
    whereUsed: 'Home hero atmospheric reel poster',
    originalNeeded: 'Still frame of lobby arrival, 1920 x 1080 px',
  },
  rooms_hero: {
    src: p('rooms_hero.svg'),
    alt: 'Sunlit bedroom with walnut joinery and stone terrace',
    width: 2400,
    height: 1200,
    whereUsed: 'Rooms & suites landing header',
    originalNeeded: 'Wide room photography, 2400 x 1200 px',
  },
  suites_hero: {
    src: p('suites_hero.svg'),
    alt: 'Penthouse living salon opening onto lagoon terrace',
    width: 2400,
    height: 1200,
    whereUsed: 'Suites showcase banner',
    originalNeeded: 'Wide suite photography, 2400 x 1200 px',
  },
  // Room type 5-photo galleries
  ...Object.fromEntries(
    ['deluxe', 'terrace', 'suite', 'corner', 'penthouse'].flatMap((type) =>
      [1, 2, 3, 4, 5].map((idx) => {
        const labels = ['bedroom', 'bathroom', 'view', 'detail', 'lounge'];
        return [
          `room_${type}_${idx}`,
          {
            src: p(`room_${type}_${idx}.svg`),
            alt: `${type.charAt(0).toUpperCase() + type.slice(1)} ${labels[idx - 1]} view`,
            width: 1600,
            height: 1067,
            whereUsed: `Room type (${type}) gallery slot ${idx}`,
            originalNeeded: `${type} ${labels[idx - 1]}, 1600 x 1067 px`,
          },
        ];
      })
    )
  ),
  dining_hero: {
    src: p('dining_hero.svg'),
    alt: 'The Veranda Dining Room with linen tables and olive trees',
    width: 1600,
    height: 1067,
    whereUsed: 'Dining page hero',
    originalNeeded: 'Restaurant interior, 1600 x 1067 px',
  },
  restaurant_1: { src: p('restaurant_1.svg'), alt: 'Wood-fired coastal sea bass', width: 1600, height: 1067, whereUsed: 'Dining showcase', originalNeeded: 'Signature dish, 1600 x 1067 px' },
  restaurant_2: { src: p('restaurant_2.svg'), alt: 'Veranda courtyard seating', width: 1600, height: 1067, whereUsed: 'Dining showcase', originalNeeded: 'Restaurant dining room, 1600 x 1067 px' },
  restaurant_3: { src: p('restaurant_3.svg'), alt: 'Charred Lagos prawn carpaccio', width: 1600, height: 1067, whereUsed: 'Dining showcase', originalNeeded: 'Signature starter, 1600 x 1067 px' },
  restaurant_4: { src: p('restaurant_4.svg'), alt: 'Artisanal morning pastry table', width: 1600, height: 1067, whereUsed: 'Dining showcase', originalNeeded: 'Breakfast spread, 1600 x 1067 px' },
  bar_1: { src: p('bar_1.svg'), alt: 'Amber Cellar brass bar counter', width: 1600, height: 1067, whereUsed: 'Dining & Bar', originalNeeded: 'Bar interior, 1600 x 1067 px' },
  bar_2: { src: p('bar_2.svg'), alt: 'Bourdillon Negroni served in crystal', width: 1600, height: 1067, whereUsed: 'Dining & Bar', originalNeeded: 'Signature cocktail, 1600 x 1067 px' },

  spa_hero: { src: p('spa_hero.svg'), alt: 'Limestone thermal pool pavilion', width: 1600, height: 1067, whereUsed: 'Spa & Wellness hero', originalNeeded: 'Spa pool pavilion, 1600 x 1067 px' },
  spa_1: { src: p('spa_1.svg'), alt: 'Candlelit limestone treatment suite', width: 1600, height: 1067, whereUsed: 'Spa gallery', originalNeeded: 'Treatment room, 1600 x 1067 px' },
  spa_2: { src: p('spa_2.svg'), alt: 'Lap pool overlooking palms', width: 1600, height: 1067, whereUsed: 'Spa gallery', originalNeeded: 'Heated lap pool, 1600 x 1067 px' },
  spa_3: { src: p('spa_3.svg'), alt: 'Cold-pressed neroli & shea apothecary', width: 1600, height: 1067, whereUsed: 'Spa gallery', originalNeeded: 'Botanical spa products, 1600 x 1067 px' },
  spa_4: { src: p('spa_4.svg'), alt: 'Private steam hammam sanctuary', width: 1600, height: 1067, whereUsed: 'Spa gallery', originalNeeded: 'Hammam & sauna, 1600 x 1067 px' },

  experiences_1: { src: p('experiences_1.svg'), alt: 'Private sunset boat charter on Lagos Lagoon', width: 1200, height: 800, whereUsed: 'Experiences section', originalNeeded: 'Lagoon boat excursion, 1200 x 800 px' },
  experiences_2: { src: p('experiences_2.svg'), alt: 'Chauffeured arrival sedan at porte-cochere', width: 1200, height: 800, whereUsed: 'Experiences & booking extras', originalNeeded: 'Airport chauffeur pickup, 1200 x 800 px' },
  experiences_3: { src: p('experiences_3.svg'), alt: 'Private gallery tour in Victoria Island', width: 1200, height: 800, whereUsed: 'Experiences section', originalNeeded: 'Curated art gallery tour, 1200 x 800 px' },
  experiences_4: { src: p('experiences_4.svg'), alt: 'Chef-led botanical garden tasting', width: 1200, height: 800, whereUsed: 'Experiences section', originalNeeded: 'Culinary workshop, 1200 x 800 px' },

  events_hero: { src: p('events_hero.svg'), alt: 'The Pavilion ballroom with arched timber ceiling', width: 1600, height: 1067, whereUsed: 'Events & Meetings hero', originalNeeded: 'Ballroom architecture, 1600 x 1067 px' },
  ballroom_1: { src: p('ballroom_1.svg'), alt: 'Pavilion reception dining setup', width: 1600, height: 1067, whereUsed: 'Events gallery', originalNeeded: 'Ballroom banquet setup, 1600 x 1067 px' },
  ballroom_2: { src: p('ballroom_2.svg'), alt: 'Evening floral & candlelit salon', width: 1600, height: 1067, whereUsed: 'Events gallery', originalNeeded: 'Evening salon reception, 1600 x 1067 px' },
  ballroom_3: { src: p('ballroom_3.svg'), alt: 'Courtyard cocktail terrace', width: 1600, height: 1067, whereUsed: 'Events gallery', originalNeeded: 'Terrace event setup, 1600 x 1067 px' },
  meeting_1: { src: p('meeting_1.svg'), alt: 'Bourdillon Boardroom I walnut table', width: 1600, height: 1067, whereUsed: 'Events & boardrooms', originalNeeded: 'Executive boardroom, 1600 x 1067 px' },
  meeting_2: { src: p('meeting_2.svg'), alt: 'Private screening & presentation lounge', width: 1600, height: 1067, whereUsed: 'Events & boardrooms', originalNeeded: 'Private salon boardroom, 1600 x 1067 px' },

  ...Object.fromEntries(
    Array.from({ length: 12 }, (_, i) => i + 1).map((n) => [
      `gallery_${n}`,
      {
        src: p(`gallery_${n}.svg`),
        alt: `Maison Aurelia architectural study ${n}`,
        width: 1600,
        height: 1067,
        whereUsed: 'Gallery page',
        originalNeeded: `Best-of editorial hotel photography #${n}, 1600 px long edge`,
      },
    ])
  ),

  about_story: { src: p('about_story.svg'), alt: 'Original 1968 modernist facade study on Bourdillon', width: 1000, height: 1250, whereUsed: 'About / Story section', originalNeeded: 'Hotel heritage portrait, 1000 x 1250 px' },
  team_1: { src: p('team_1.svg'), alt: 'Chidi Nwosu, General Manager', width: 1000, height: 1250, whereUsed: 'About / Leadership', originalNeeded: 'GM portrait, 1000 x 1250 px' },
  team_2: { src: p('team_2.svg'), alt: 'Laurent Moreau, Executive Chef', width: 1000, height: 1250, whereUsed: 'About / Leadership', originalNeeded: 'Chef portrait, 1000 x 1250 px' },
  team_3: { src: p('team_3.svg'), alt: 'Soraia Mendes, Spa Director', width: 1000, height: 1250, whereUsed: 'About / Leadership', originalNeeded: 'Spa Director portrait, 1000 x 1250 px' },
  team_4: { src: p('team_4.svg'), alt: 'Amara Okafor, Head of Guest Experience', width: 1000, height: 1250, whereUsed: 'About / Leadership', originalNeeded: 'Guest Experience portrait, 1000 x 1250 px' },

  location_map_static: { src: p('location_map_static.svg'), alt: 'Stylized Ikoyi and Victoria Island neighborhood map', width: 1600, height: 900, whereUsed: 'Location & Contact page', originalNeeded: 'Branded architectural street map, 1600 x 900 px' },

  offer_1: { src: p('offer_1.svg'), alt: 'Extended Sanctuary 5-Night Retreat', width: 1200, height: 800, whereUsed: 'Offers & Booking', originalNeeded: 'Promotional suite offer, 1200 x 800 px' },
  offer_2: { src: p('offer_2.svg'), alt: 'Weekend Atelier Gastronomy Package', width: 1200, height: 800, whereUsed: 'Offers & Booking', originalNeeded: 'Dining offer photography, 1200 x 800 px' },
  offer_3: { src: p('offer_3.svg'), alt: 'Restorative Hammam & Lagoon Escape', width: 1200, height: 800, whereUsed: 'Offers & Booking', originalNeeded: 'Spa retreat offer, 1200 x 800 px' },

  auth_side: { src: p('auth_side.svg'), alt: 'Warm travertine staircase bathed in morning light', width: 1200, height: 1600, whereUsed: 'Login & Register side panel', originalNeeded: 'Vertical lobby detail, 1200 x 1600 px' },
  og_default: { src: p('og_default.svg'), alt: 'Maison Aurelia share banner', width: 1200, height: 630, whereUsed: 'OpenGraph social metadata', originalNeeded: 'Social share banner, 1200 x 630 px' },

  avatar_default: { src: p('avatar_default.svg'), alt: 'Guest profile emblem', width: 400, height: 400, whereUsed: 'Guest portal & header', originalNeeded: 'Default avatar, 400 x 400 px' },
  staff_avatar_1: { src: p('staff_avatar_1.svg'), alt: 'Staff member portrait 1', width: 400, height: 400, whereUsed: 'Staff dashboards', originalNeeded: 'Staff headshot 1, 400 x 400 px' },
  staff_avatar_2: { src: p('staff_avatar_2.svg'), alt: 'Staff member portrait 2', width: 400, height: 400, whereUsed: 'Staff dashboards', originalNeeded: 'Staff headshot 2, 400 x 400 px' },
  staff_avatar_3: { src: p('staff_avatar_3.svg'), alt: 'Staff member portrait 3', width: 400, height: 400, whereUsed: 'Staff dashboards', originalNeeded: 'Staff headshot 3, 400 x 400 px' },
  staff_avatar_4: { src: p('staff_avatar_4.svg'), alt: 'Staff member portrait 4', width: 400, height: 400, whereUsed: 'Staff dashboards', originalNeeded: 'Staff headshot 4, 400 x 400 px' },

  receipt_header: { src: p('receipt_header.svg'), alt: 'Maison Aurelia receipt letterhead', width: 1200, height: 300, whereUsed: 'PDF receipts & folio statements', originalNeeded: 'Branded letterhead banner, 1200 x 300 px' },
  email_header: { src: p('email_header.svg'), alt: 'Maison Aurelia email letterhead', width: 1200, height: 300, whereUsed: 'Confirmation & pre-arrival emails', originalNeeded: 'Branded email header banner, 1200 x 300 px' },

  empty_state_1: { src: p('empty_state_1.svg'), alt: 'Calm architectural arch illustration', width: 800, height: 600, whereUsed: 'Empty stays / bookings state', originalNeeded: 'Minimal architectural illustration, 800 x 600 px' },
  empty_state_2: { src: p('empty_state_2.svg'), alt: 'Quiet table setting illustration', width: 800, height: 600, whereUsed: 'Empty dining orders state', originalNeeded: 'Minimal dining illustration, 800 x 600 px' },
  empty_state_3: { src: p('empty_state_3.svg'), alt: 'Botanical olive branch illustration', width: 800, height: 600, whereUsed: 'Empty housekeeping / maintenance queue', originalNeeded: 'Minimal botanical illustration, 800 x 600 px' },
  empty_state_4: { src: p('empty_state_4.svg'), alt: 'Ledger folio seal illustration', width: 800, height: 600, whereUsed: 'Empty financial / audit state', originalNeeded: 'Minimal ledger illustration, 800 x 600 px' },

  menu_item_placeholder: { src: p('menu_item_placeholder.svg'), alt: 'Plated seasonal dish', width: 800, height: 800, whereUsed: 'Dining menu cards', originalNeeded: 'Square culinary dish photo, 800 x 800 px' },
};

export function getImage(key?: string | null): ImageAsset {
  if (key && IMAGES[key]) {
    return IMAGES[key];
  }
  return IMAGES.hero_home;
}
