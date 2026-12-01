"""Build brothers-theme.css: re-emit only the color/font declarations of Journal's dynamic CSS,
remapped to the brand palette (white / deep slate #1e293b / sky blue #38bdf8, Inter + Plus Jakarta Sans)."""
import re, sys

src, out = sys.argv[1], sys.argv[2]
css = re.sub(r'/\*.*?\*/', '', open(src, encoding='utf-8').read(), flags=re.S)

INK, ACCENT = "#1e293b", "#38bdf8"  # deep slate text, sky blue accent
COLORS = {
    'rgb(0, 0, 0)': INK, 'rgb(51, 55, 69)': INK, 'rgb(50, 54, 70)': INK,
    'rgb(60, 66, 91)': INK, 'rgb(56, 56, 56)': INK, 'rgb(42, 43, 46)': INK,
    'rgb(221, 0, 23)': ACCENT, 'rgb(235, 88, 88)': ACCENT, 'rgb(244, 67, 54)': ACCENT,
    'rgb(234, 35, 73)': ACCENT, 'rgb(240, 14, 14)': ACCENT,
}
# product cards keep Journal's original shape and Roboto font (user's choice); only their colors are remapped
CARD = re.compile(r'product-grid-item|product-list-item|product-wrapper|label-(latest|sale|outofstock)')
PROPS = ('color', 'background', 'background-color', 'border-color', 'border', 'border-top', 'border-bottom',
         'border-left', 'border-right', 'border-top-color', 'border-bottom-color', 'border-left-color',
         'border-right-color', 'fill', 'outline-color', 'box-shadow', 'text-shadow')


def remap_decls(body, keep_font=False):
    kept = []
    for d in body.split(';'):
        if ':' not in d:
            continue
        prop, val = (x.strip() for x in d.split(':', 1))
        p = prop.lower()
        if p == 'font-family':
            if keep_font:
                continue
            kept.append('font-family: var(--be-body)' + (' !important' if '!important' in val else ''))
        elif p in PROPS and any(c in val for c in COLORS):
            for k, v in COLORS.items():
                val = val.replace(k, v)
            kept.append(f'{prop}: {val}')
    # white text on a sky-blue fill is ~2:1, so anything filled with the accent gets slate text
    if any(d.split(':')[0] in ('background', 'background-color') and ACCENT in d for d in kept):
        kept = [d for d in kept if not d.startswith('color:')] + [f'color: {INK}']
    return ';'.join(kept)


def walk(text):
    """Yield css text with only remapped declarations, keeping @media wrappers."""
    res, i, n = [], 0, len(text)
    while i < n:
        j = text.find('{', i)
        if j < 0:
            break
        sel = text[i:j].strip()
        depth, k = 1, j + 1
        while depth and k < n:
            depth += {'{': 1, '}': -1}.get(text[k], 0)
            k += 1
        body = text[j + 1:k - 1]
        if sel.startswith('@media') or sel.startswith('@supports'):
            inner = walk(body)
            if inner:
                res.append(f'{sel} {{\n{inner}\n}}')
        elif not sel.startswith('@'):
            decls = remap_decls(body, keep_font=bool(CARD.search(sel)))
            if decls:
                res.append(f'{sel} {{ {decls} }}')
        i = k
    return '\n'.join(res)


rules = walk(css)
assert '{' in rules and 'rgb(221, 0, 23)' not in rules and 'rgb(0, 0, 0)' not in rules

head = """/* Brothers Electronics site theme: white / deep slate / sky blue, Inter body + Plus Jakarta Sans headings.
   GENERATED from Journal's dynamic CSS (index.php?route=journal2/assets/css) by remapping its colors and fonts.
   Loaded right after it, so the same selectors win. shortcut: colors changed later in Journal admin
   are overridden by this snapshot; regenerate if the theme settings change. */
:root { --be-bg: #fff; --be-ink: #1e293b; --be-accent: #38bdf8; --be-accent-dark: #0284c7;
  --be-body: "Inter", Arial, sans-serif; --be-heading: "Plus Jakarta Sans", "Inter", Arial, sans-serif; }
body { background-color: var(--be-bg); color: var(--be-ink); font-family: var(--be-body); }

"""
tail = """

/* headings */
h1, h2, h3, h4, h5, h6, .heading-title, .box-heading, .box-heading a, .htabs a, #footer h3, .mega-menu div > h3 {
  font-family: var(--be-heading) !important; font-weight: 700; }

/* section titles: centered in their dark bar */
.box-heading.box-sections > ul > li > a { text-align: center !important; }

/* Popular Categories title only: no dark bar; centered title with a short sky underline */
.section-category .box-heading.box-sections {
  background: transparent !important; height: auto !important; line-height: normal !important; margin: 8px 0 18px !important;
}
.section-category .box-heading.box-sections > ul, .section-category .box-heading.box-sections > ul > li { height: auto !important; line-height: normal !important; background: none !important; }
.section-category .box-heading.box-sections > ul > li > a {
  display: block; position: relative; text-align: center !important; padding: 0 0 12px !important; background: none !important;
  font: 700 22px/1.25 var(--be-heading) !important; letter-spacing: .3px; text-transform: uppercase; color: var(--be-ink) !important;
}
.section-category .box-heading.box-sections > ul > li > a::after {
  content: ""; position: absolute; left: 50%; bottom: 0; width: 48px; height: 3px; margin-left: -24px;
  border-radius: 3px; background: var(--be-accent);
}
.section-category .box-heading .bx-section-sub {
  margin: 10px 0 0; text-align: center; font: 400 15px/1.4 var(--be-body); color: #64748b; text-transform: none;
}
/* two promo banners above the brand strip (inserted by brothers.twig) */
.bx-promo-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 10px 0 40px; }
.bx-promo { display: block; overflow: hidden; border-radius: 10px; }
.bx-promo img { display: block; width: 100%; height: auto; aspect-ratio: 620 / 286; object-fit: cover; transition: transform .35s ease; }
.bx-promo:hover img { transform: scale(1.03); }
@media (max-width: 760px) { .bx-promo-row { gap: 10px; margin: 6px 0 28px; } .bx-promo { border-radius: 6px; } }

/* brand strip title: same look as the Featured Categories title */
.carousel-brand .htabs.box-heading {
  float: none !important; height: auto !important; line-height: normal !important; margin: 8px 0 22px !important;
  background: none !important; border: 0 !important; text-align: center;
}
.carousel-brand .htabs.box-heading a.atab {
  float: none !important; display: inline-block; position: relative; padding: 0 0 12px !important; margin: 0 !important;
  background: none !important; border: 0 !important; cursor: default;
  font: 700 22px/1.25 var(--be-heading) !important; letter-spacing: .3px; text-transform: uppercase; color: var(--be-ink) !important;
}
.carousel-brand .htabs.box-heading a.atab::after {
  content: ""; position: absolute; left: 50%; bottom: 0; width: 48px; height: 3px; margin-left: -24px;
  border-radius: 3px; background: var(--be-accent);
}
.carousel-brand .htabs.box-heading .bx-section-sub {
  margin: 10px 0 0; text-align: center; font: 400 15px/1.4 var(--be-body); color: #64748b; text-transform: none;
}
@media (max-width: 760px) {
  .carousel-brand .htabs.box-heading { margin: 4px 0 16px !important; }
  .carousel-brand .htabs.box-heading a.atab { font-size: 18px !important; padding-bottom: 10px !important; }
  .carousel-brand .htabs.box-heading .bx-section-sub { font-size: 13px; margin-top: 8px; }
}

/* desktop: categories become a horizontal slider (~7 visible); arrows + mouse drag added by brothers.twig.
   Overrides Journal's isotope absolute positioning. Phones keep the 3-per-row grid. */
@media (min-width: 761px) {
  .section-category .box-content { position: relative; }
  .section-category .product-grid {
    display: flex !important; flex-wrap: nowrap !important; gap: 16px; height: auto !important; padding: 6px 2px !important;
    overflow-x: auto !important; overflow-y: hidden !important; width: 100% !important; margin: 0 !important; /* Journal: visible + -10px gutter */
    scroll-snap-type: x mandatory; scroll-behavior: smooth; scrollbar-width: none; cursor: grab;
  }
  .section-category .product-grid::-webkit-scrollbar { display: none; }
  .section-category .product-grid.is-dragging { cursor: grabbing; scroll-snap-type: none; scroll-behavior: auto; }
  .section-category .product-grid > .product-grid-item {
    position: static !important; left: auto !important; top: auto !important; transform: none !important;
    flex: 0 0 calc((100% - 6 * 16px) / 7); width: auto !important; padding: 0 !important; scroll-snap-align: start;
  }
  .section-category .product-grid img { -webkit-user-drag: none; user-select: none; }
  .bx-cat-arrow {
    position: absolute; top: 40px; z-index: 5; display: flex; align-items: center; justify-content: center;
    width: 38px; height: 38px; padding: 0; border: 1px solid #e2e8f0; border-radius: 50%; background: #fff; color: var(--be-ink);
    box-shadow: 0 4px 12px rgba(15, 23, 42, .12); cursor: pointer; transition: opacity .2s ease, background-color .2s ease;
  }
  .bx-cat-arrow:hover { background: var(--be-accent); border-color: var(--be-accent); }
  .bx-cat-arrow svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
  .bx-cat-arrow.bx-prev { left: -14px; }
  .bx-cat-arrow.bx-next { right: -14px; }
  .bx-cat-arrow.is-off { opacity: 0; pointer-events: none; }
}
@media (max-width: 760px) { .bx-cat-arrow { display: none; } }
/* phones: categories in 1 row that swipes sideways (~4.5 visible so the next one peeks in),
   icons only, no names; overrides isotope's absolute positions */
@media (max-width: 760px) {
  .section-category .product-grid {
    display: grid !important; grid-template-rows: auto; grid-auto-flow: column;
    grid-auto-columns: calc((100% - 4 * 8px) / 4.5); gap: 12px 8px;
    height: auto !important; width: 100% !important; margin: 0 0 24px !important; padding: 0 !important;
    overflow-x: auto !important; overflow-y: hidden !important; scroll-snap-type: x mandatory; scrollbar-width: none;
  }
  .section-category .product-grid::-webkit-scrollbar { display: none; }
  .section-category .product-grid > .product-grid-item { scroll-snap-align: start; }
  .section-category .product-grid > .product-grid-item {
    position: static !important; left: auto !important; top: auto !important; transform: none !important;
    width: auto !important; padding: 0 !important; margin: 0 !important;
  }
  .section-category .product-grid-item .product-wrapper { padding: 0 !important; margin: 0 !important; } /* Journal's 20px gutter */
  .section-category .product-grid-item .image a { width: 100% !important; height: auto !important; aspect-ratio: 1 / 1; max-width: 62px; margin: 0 auto; padding: 6px !important; }
  .section-category .product-grid-item .product-details { display: none !important; }
}
@media (max-width: 760px) {
  .section-category .box-heading .bx-section-sub { font-size: 13px; margin-top: 8px; }
  .section-category .box-heading.box-sections { margin: 4px 0 14px !important; }
  .section-category .box-heading.box-sections > ul > li > a { font-size: 18px !important; padding-bottom: 10px !important; }
}

/* product cards: original Journal font (body is Inter now) */
.product-grid-item, .product-list-item { font-family: "Roboto", Arial, sans-serif; }
/* shorter grid cards: no description (name + price are enough in a grid) */
.product-grid-item .description { display: none !important; }
/* card buttons: wide "Order now" + outlined basket (the cart button); wishlist/compare hidden on cards */
.product-grid-item .button-group {
  display: flex !important; align-items: center; gap: 8px; padding: 4px 10px 12px !important; margin: 0 !important;
}
.product-grid-item .button-group .wishlist, .product-grid-item .button-group .compare { display: none !important; }
/* "Popular Categories" tiles: rounded card, icon in a soft sky circle, name below */
.section-category .product-grid-item .product-wrapper,
.section-category .product-grid-item .product-wrapper:hover {
  border: 0 !important; background: transparent !important; box-shadow: none !important; transform: none !important; padding: 8px 4px;
}
.section-category .product-grid-item .image a { transition: background-color .2s ease, transform .2s ease !important; }
.section-category .product-grid-item .product-wrapper:hover .image a { transform: translateY(-3px); }
.section-category .product-grid-item .product-wrapper:hover .name a { color: #0284c7 !important; }
.section-category .product-grid-item .image a {
  display: flex !important; align-items: center; justify-content: center; width: 88px; height: 88px; margin: 0 auto; padding: 6px;
  border-radius: 50%; background: #f0f9ff; transition: background-color .2s ease;
}
.section-category .product-grid-item .product-wrapper:hover .image a { background: #e0f2fe; }
.section-category .product-grid-item .image img { width: 100% !important; height: 100% !important; object-fit: contain; }
.section-category .product-grid-item .p-over { display: none !important; }
.section-category .product-grid-item .name { height: auto !important; }
.section-category .product-grid-item .name a {
  display: block; padding: 10px 2px 0 !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  font: 600 13px/1.3 var(--be-body) !important; color: var(--be-ink) !important;
}
@media (max-width: 760px) {
  .section-category .product-grid-item .product-wrapper { padding: 6px 2px; }
  .section-category .product-grid-item .image a { width: 68px; height: 68px; padding: 5px; }
  .section-category .product-grid-item .name a { font-size: 12px !important; }
}

/* card hover border: pale sky instead of the full accent */
.product-grid-item .product-wrapper:hover { border-color: #bae6fd !important; }
/* wishlist heart on the image's bottom-right corner (moved there by brothers.twig) */
.product-grid-item .image { position: relative; }
.product-grid-item .image .bx-wish {
  position: absolute !important; left: auto !important; top: auto !important; right: 8px !important; bottom: 8px !important;
  width: auto !important; float: none !important; z-index: 3; margin: 0 !important; padding: 0 !important; }
.product-grid-item .image .bx-wish a {
  display: block !important; position: relative; width: 34px !important; height: 34px !important; padding: 0 !important;
  border-radius: 50%; background-color: #fff !important; box-shadow: 0 2px 8px rgba(15, 23, 42, .15);
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231e293b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z'/%3E%3C/svg%3E") !important;
  background-repeat: no-repeat !important; background-position: center !important; background-size: 18px !important;
  transition: transform .2s ease, background-color .2s ease;
}
.product-grid-item .image .bx-wish a:hover {
  transform: scale(1.08); background-color: var(--be-accent) !important;
}
.product-grid-item .image .bx-wish a > i, .product-grid-item .image .bx-wish a::before,
.product-grid-item .image .bx-wish a::after { display: none !important; } /* old icon font and tooltip */
.product-grid-item .image .bx-wish .button-wishlist-text { /* visually hidden, still read as "Add to Wish List" */
  position: absolute !important; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.product-grid-item .bx-order-now {
  flex: 1 1 auto; display: flex; align-items: center; justify-content: center; height: 38px; min-width: 0;
  border-radius: 4px; background: var(--be-accent); color: var(--be-ink) !important;
  font: 600 13px/1 "Roboto", Arial, sans-serif; text-transform: uppercase; letter-spacing: .3px; text-decoration: none; white-space: nowrap;
  transition: background-color .2s ease, color .2s ease;
}
.product-grid-item .bx-order-now:hover { background: var(--be-ink); color: #fff !important; }
.product-grid-item .bx-order-now.is-loading { opacity: .6; pointer-events: none; }
.product-grid-item .button-group .cart { flex: 0 0 38px; width: 38px; height: 38px !important; margin: 0 !important; padding: 0 !important; }
/* price: drop Journal's divider lines, sit closer to the name and buttons */
.product-grid-item .price {
  border: 0 !important; padding: 0 !important; margin: 2px 0 10px !important;
  font-size: 16px !important; font-weight: 700 !important; line-height: 1.3 !important;
}
.product-grid-item .button-group .cart a {
  display: block !important; width: 38px !important; height: 38px !important; padding: 0 !important; margin: 0 !important;
  border: 1.5px solid var(--be-accent) !important; border-radius: 4px; background-color: #fff !important; box-shadow: none !important;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231e293b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m15 11-1 9'/%3E%3Cpath d='m19 11-4-7'/%3E%3Cpath d='M2 11h20'/%3E%3Cpath d='m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4'/%3E%3Cpath d='M4.5 15.5h15'/%3E%3Cpath d='m5 11 4-7'/%3E%3Cpath d='m9 11 1 9'/%3E%3C/svg%3E") !important;
  background-repeat: no-repeat !important; background-position: center !important; background-size: 20px !important;
  transition: background-color .2s ease;
}
.product-grid-item .button-group .cart a:hover { background-color: #e0f2fe !important; }
.product-grid-item .button-group .cart a > i, .product-grid-item .button-group .cart a::after,
.product-grid-item .button-group .cart a::before { display: none !important; } /* old icon font and tooltip */
.product-grid-item .button-group .cart a { position: relative; }
.product-grid-item .button-group .cart a .button-cart-text { /* visually hidden, still read as "Add to Cart" */
  position: absolute !important; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
/* wide screens: 5 products per row instead of Journal's 6 (xl-16 applies above 1220px) */
@media (min-width: 1221px) { .product-grid-item.xl-16 { width: 20% !important; } }

/* brand logo strip: endless right-to-left scroll set up by brothers.twig; no dots or arrows */
.carousel-brand .swiper-pagination, .carousel-brand .swiper-button-next, .carousel-brand .swiper-button-prev { display: none !important; }
.carousel-brand .bx-marquee {
  display: flex; width: max-content; transform: translateX(0);
  animation: bx-marquee linear infinite; animation-duration: 40s;
}
.carousel-brand .bx-marquee > .swiper-slide { flex: 0 0 auto; width: 84px !important; margin-right: 16px; }
@media (max-width: 760px) { .carousel-brand .bx-marquee > .swiper-slide { width: 64px !important; margin-right: 12px; } }
.carousel-brand .bx-marquee-on:hover .bx-marquee { animation-play-state: paused; }
.carousel-brand { margin-bottom: 30px !important; } /* the removed dots used to provide this gap above the footer */
/* round logo tiles (logos sit mid-square, so the circle only trims empty corners) */
.carousel-brand .product-wrapper {
  border-radius: 50% !important; overflow: hidden; aspect-ratio: 1 / 1;
  border: 2px solid #e2e8f0 !important; background: #fff; transition: border-color .2s ease, box-shadow .2s ease;
}
.carousel-brand .product-wrapper:hover { border-color: var(--be-accent) !important; box-shadow: 0 4px 12px rgba(15, 23, 42, .12); }
.carousel-brand .product-wrapper .image, .carousel-brand .product-wrapper .image a { display: block; width: 100%; height: 100%; }
.carousel-brand .product-wrapper img { width: 100% !important; height: 100% !important; object-fit: cover; border-radius: 50%; }
@keyframes bx-marquee { to { transform: translateX(var(--bx-marquee-dist, -50%)); } }
@media (prefers-reduced-motion: reduce) { .carousel-brand .bx-marquee { animation: none; } }

/* ---------- product details page ---------- */
/* gallery: rounded frame + rounded thumbnails */
.product-info .left .image { border: 1px solid #e2e8f0 !important; border-radius: 14px; overflow: hidden; background: #fff; }
.product-info .left .image-additional .swiper-slide a,
.product-info .left .image-additional .swiper-slide img { border-radius: 10px; }
.product-info .left .image-additional .swiper-slide a { display: block; border: 1px solid #e2e8f0 !important; overflow: hidden; }
.product-info .left .image-additional .swiper-slide a:hover { border-color: var(--be-accent) !important; }
.product-info .left .gallery-text { color: #64748b; }
/* buy box: one clean white column instead of grey/dark bars */
.product-info .right .heading-title {
  background: none !important; height: auto !important; padding: 0 !important; margin: 0 0 14px !important;
  white-space: normal !important; overflow: visible !important; text-overflow: clip !important;
  font: 700 26px/1.3 var(--be-heading) !important; color: var(--be-ink) !important; text-transform: none !important;
}
.product-info .right #product > *, .product-info .right #product .options, .product-info .right #product .cart,
.product-info .right #product .rating, .product-info .right #product .social, .product-info .right #product .bx-share {
  background: none !important; border: 0 !important;
}
.product-info .right ul.description {
  display: flex; flex-wrap: wrap; gap: 6px 22px; margin: 0 0 16px !important; padding: 0 0 14px !important;
  border-bottom: 1px solid #e2e8f0 !important; color: #475569; font-size: 14px;
}
.product-info .right ul.description li { width: auto !important; padding: 0 !important; }
.product-info .right ul.description li b, .product-info .right ul.description li span:first-child { color: #64748b; font-weight: 500; }
.product-info .right ul.description a { color: var(--be-ink) !important; font-weight: 600; }
.product-info .right ul.description .product-views-count { order: 9; float: none !important; color: #94a3b8; }
.product-info .right .journal-stock {
  display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 700;
}
.product-info .right .journal-stock.instock { background: #dcfce7; color: #15803d !important; }
.product-info .right .journal-stock:not(.instock) { background: #fee2e2; color: #b91c1c !important; }
/* price: big new price, struck old price, save badge (added by brothers.twig) */
.product-info .right ul.price {
  display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; margin: 0 0 18px !important; padding: 0 !important;
}
.product-info .right ul.price li { padding: 0 !important; margin: 0 !important; width: auto !important; background: none !important; }
.product-info .right .price-new, .product-info .right .product-price {
  order: 1; font: 800 32px/1.1 var(--be-heading) !important; color: var(--be-ink) !important;
}
.product-info .right .price-old {
  order: 2; font: 500 18px/1.1 var(--be-body) !important; color: #94a3b8 !important; text-decoration: line-through;
}
.product-info .right .bx-save {
  order: 3; padding: 4px 10px !important; border-radius: 999px; background: #dcfce7 !important; color: #15803d;
  font: 700 13px/1.2 var(--be-body);
}
/* options: light label + selectable chips */
.product-info .right .options { padding: 0 !important; margin: 0 0 18px !important; }
.product-info .right .options > h3 { display: none !important; }
.product-info .right .options .control-label {
  display: block; margin: 0 0 8px; padding: 0 !important; background: none !important;
  font: 600 14px/1.3 var(--be-body) !important; color: var(--be-ink) !important;
}
.product-info .right .options .option { margin: 0 0 14px !important; padding: 0 !important; }
.product-info .right .options .option ul { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; }
.product-info .right .options .option ul li {
  margin: 0 !important; padding: 7px 16px !important; border: 1.5px solid #cbd5e1 !important; border-radius: 8px !important;
  background: #fff !important; color: var(--be-ink) !important; font: 500 14px/1.2 var(--be-body); cursor: pointer;
  transition: border-color .15s ease, background-color .15s ease;
}
.product-info .right .options .option ul li:hover { border-color: var(--be-accent) !important; }
.product-info .right .options .option ul li.selected {
  border-color: var(--be-accent) !important; background: #e0f2fe !important; color: var(--be-ink) !important; font-weight: 700;
}
/* quantity + Add to Cart + Buy Now */
.product-info .right .cart { padding: 0 !important; margin: 0 0 14px !important; }
.product-info .right .cart > div { display: flex !important; flex-wrap: wrap; align-items: stretch; gap: 10px; padding: 0 !important; }
.product-info .right .cart .qty { display: inline-flex !important; align-items: stretch; height: 48px; margin: 0 !important; border: 1.5px solid #cbd5e1; border-radius: 10px; overflow: hidden; }
.product-info .right .cart .qty .text-qty { display: none !important; }
.product-info .right .cart .journal-stepper {
  display: flex !important; align-items: center; justify-content: center; width: 40px !important; height: auto !important;
  background: #f8fafc !important; color: var(--be-ink) !important; font-size: 18px !important; line-height: 1 !important;
}
.product-info .right .cart .journal-stepper:hover { background: #e0f2fe !important; }
.product-info .right .cart input[name=quantity] {
  width: 48px !important; height: auto !important; border: 0 !important; text-align: center; font-weight: 700; color: var(--be-ink) !important; background: #fff !important;
}
.product-info .right #button-cart, .product-info .right .bx-buy-now {
  flex: 1 1 150px; height: 48px !important; margin: 0 !important; padding: 0 16px !important; border-radius: 10px !important;
  font: 700 15px/1 var(--be-body) !important; text-transform: uppercase; letter-spacing: .3px; cursor: pointer;
  transition: background-color .2s ease, color .2s ease, border-color .2s ease;
}
.product-info .right #button-cart { background: #fff !important; color: var(--be-ink) !important; border: 2px solid var(--be-accent) !important; }
.product-info .right #button-cart:hover { background: #e0f2fe !important; }
.product-info .right #button-cart i { display: none !important; }
.product-info .right #button-cart, .product-info .right .bx-buy-now { display: inline-flex !important; align-items: center; justify-content: center; white-space: nowrap; box-shadow: none !important; }
.product-info .right #button-cart .button-cart-text { white-space: nowrap; }
.product-info .right .bx-buy-now { background: var(--be-accent); color: var(--be-ink); border: 2px solid var(--be-accent); }
.product-info .right .bx-buy-now:hover { background: var(--be-ink); border-color: var(--be-ink); color: #fff; }
.product-info .right .bx-buy-now.is-loading { opacity: .6; pointer-events: none; }
/* wishlist, rating, share: light inline rows */
.product-info .right .wishlist-compare { padding: 0 !important; margin: 0 0 12px !important; height: auto !important; }
.product-info .right .wishlist-compare .links a {
  display: inline-flex !important; align-items: center; gap: 6px; padding: 0 !important; background: none !important;
  color: var(--be-ink) !important; font: 600 14px/1.4 var(--be-body) !important;
}
.product-info .right .wishlist-compare .links { display: flex !important; flex-wrap: wrap; gap: 8px 24px; }
.product-info .right .wishlist-compare .links a:hover { color: #0284c7 !important; }
.product-info .right .wishlist-compare .links a i::before { color: #ef4444 !important; }
.product-info .right .rating { padding: 0 !important; margin: 0 0 12px !important; color: #64748b; }
.product-info .right .rating a { color: #0284c7 !important; }
/* product.css nudges the wishlist/compare icon 5px left; once the columns stack (<=980px) that crosses .product-info overflow:hidden edge */
@media (max-width: 980px) { .product-info .right .wishlist-compare .links a::before { right: 0 !important; } }
.product-info .right .social { padding: 12px 0 0 !important; border-top: 1px solid #e2e8f0 !important; }
/* tabs: underline style */
.product-info + * #tabs, #tabs.htabs { display: flex; flex-wrap: wrap; gap: 4px 26px; border-bottom: 1px solid #e2e8f0 !important; background: none !important; }
#tabs.htabs li { float: none !important; margin: 0 !important; }
#tabs.htabs li a {
  display: block; padding: 12px 0 !important; margin: 0 0 -1px !important; background: none !important; border: 0 !important;
  border-bottom: 3px solid transparent !important; box-shadow: none !important; border-radius: 0 !important;
  font: 600 15px/1.2 var(--be-heading) !important; color: #64748b !important; text-transform: none !important;
}
#tabs.htabs li.active a, #tabs.htabs li a:hover { color: var(--be-ink) !important; border-bottom-color: var(--be-accent) !important; }
/* phones: Journal stretches each tab to a full row; keep one row, scroll inside the bar if it ever overflows */
@media (max-width: 760px) {
  #tabs.htabs { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; gap: 0; }
  #tabs.htabs::-webkit-scrollbar { display: none; }
  #tabs.htabs li { flex: 1 0 auto; width: auto !important; min-width: 0 !important; }
  #tabs.htabs li a { width: auto; white-space: nowrap; text-align: center; }
}
#tabs.htabs + .tab-content, .tab-content.tab-pane { border: 0 !important; padding-top: 20px !important; }
/* right column "Help Menu" box: light card instead of a dark bar */
#column-right .side-category .box-heading {
  text-align: left !important; background: none !important; color: var(--be-ink) !important; padding: 0 0 10px !important;
  font: 700 16px/1.3 var(--be-heading) !important; border-bottom: 2px solid var(--be-accent) !important;
}
#column-right .side-category .box-category { border: 0 !important; background: none !important; }
#column-right .side-category .box-category a { color: #475569 !important; padding-left: 0 !important; }
#column-right .side-category .box-category a:hover { color: #0284c7 !important; }
@media (max-width: 760px) {
  .product-info .right .heading-title { font-size: 21px !important; }
  .product-info .right .price-new, .product-info .right .product-price { font-size: 26px !important; }
  .product-info .right #button-cart, .product-info .right .bx-buy-now { flex-basis: 100%; }
  .product-info .right .cart .qty { flex: 0 0 100%; justify-content: space-between; }
  .product-info .right .cart input[name=quantity] { flex: 1 1 auto; }
}

/* product page share links (replaced ShareThis): small round brand-coloured buttons */
.bx-share { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.bx-share a {
  display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%;
  color: #fff !important; transition: transform .15s ease, opacity .15s ease;
}
.bx-share a:hover { transform: translateY(-2px); opacity: .9; }
.bx-share svg { width: 17px; height: 17px; fill: currentColor; }
.bx-share .bx-share-fb { background: #1877f2; }
.bx-share .bx-share-x { background: #000; }
.bx-share .bx-share-wa { background: #25d366; }
.bx-share .bx-share-mail { background: var(--be-ink); }

/* footer (brothers-footer.twig; hidden on phones): contact pills | quick links + payments | shops + social */
.bx-footer { background: #0f172a; color: #cbd5e1; font: 400 14px/1.55 var(--be-body); }
.bx-footer-grid {
  display: grid; grid-template-columns: 1fr 1.35fr 1fr; max-width: 1280px; margin: 0 auto; padding: 52px 16px 40px;
}
.bx-f-col { padding: 0 36px; }
.bx-f-col + .bx-f-col { border-left: 1px solid rgba(148, 163, 184, .2); }
.bx-f-col:first-child { padding-left: 0; }
.bx-f-col:last-child { padding-right: 0; }
.bx-footer h3 {
  position: relative; margin: 0 0 20px; padding: 0 0 10px; border: 0;
  font: 700 16px/1.3 var(--be-heading); letter-spacing: .3px; color: #fff; text-transform: none;
}
.bx-footer h3::after { content: ""; position: absolute; left: 0; bottom: 0; width: 28px; height: 3px; border-radius: 3px; background: var(--be-accent); }
.bx-f-links h3 { text-align: center; }
.bx-f-links h3::after { left: 50%; margin-left: -14px; }
/* contact pills */
.bx-pill {
  display: flex; align-items: center; gap: 12px; margin: 0 0 12px; padding: 6px 18px 6px 6px; max-width: 320px;
  border: 1px solid rgba(148, 163, 184, .35); border-radius: 999px; color: #fff !important; text-decoration: none;
  font: 600 15px/1.2 var(--be-body); letter-spacing: .2px; transition: border-color .2s ease, background-color .2s ease;
}
.bx-pill:hover { border-color: var(--be-accent); background: rgba(56, 189, 248, .08); }
.bx-pill-ic {
  flex: 0 0 34px; display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%;
  background: #22c55e; color: #fff; /* phone/call green, like the old footer's call icons */
}
.bx-pill-ic.bx-ic-fill { background: #25d366; } /* WhatsApp green */
.bx-pill-ic svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.bx-pill-ic.bx-ic-fill svg { fill: currentColor; stroke: none; width: 19px; height: 19px; }
/* quick links: inline, separated by thin bars */
.bx-f-linklist { display: flex; flex-wrap: wrap; justify-content: center; row-gap: 10px; margin-bottom: 30px; }
.bx-f-linklist a { padding: 0 14px; line-height: 1.2; color: #cbd5e1 !important; text-decoration: none; transition: color .2s ease; }
.bx-f-linklist a + a { border-left: 1px solid rgba(148, 163, 184, .35); }
.bx-f-linklist a:hover { color: var(--be-accent) !important; }
.bx-f-payments { display: flex; justify-content: center; }
.bx-f-payments a, .bx-f-payments > img { display: block; padding: 6px 10px; border-radius: 8px; background: #fff; }
.bx-f-payments img { display: block; max-width: 100%; height: auto; }
/* shops + social */
.bx-f-shop { margin: 0 0 16px; }
.bx-f-shop strong { display: block; margin-bottom: 2px; color: #fff; font-weight: 600; }
.bx-f-shop p { margin: 0; color: #cbd5e1; }
.bx-f-social { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
.bx-f-social a {
  display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%;
  background: var(--be-accent); color: var(--be-ink) !important; transition: transform .2s ease, background-color .2s ease;
}
.bx-f-social a:hover { transform: translateY(-2px); opacity: .9; }
/* each network in its own brand colour */
.bx-f-social a[data-network] { color: #fff !important; }
.bx-f-social a[data-network="facebook"] { background: #1877f2; }
.bx-f-social a[data-network="whatsapp"] { background: #25d366; }
.bx-f-social a[data-network="youtube"] { background: #ff0000; }
.bx-f-social a[data-network="instagram"] { background: #e1306c; }
.bx-f-social a[data-network="tiktok"] { background: #000; }
.bx-f-social a[data-network="messenger"] { background: #0084ff; }
.bx-f-social a[data-network="x"] { background: #000; }
.bx-f-social a[data-network="linkedin"] { background: #0a66c2; }
.bx-f-social svg { width: 19px; height: 19px; fill: currentColor; }
/* "Get Our App" install buttons (store-badge style, but PWA install) */
.bx-f-apps { margin-top: 26px; }
.bx-f-apps-title { text-align: center; }
.bx-footer .bx-f-apps-title::after { left: 50%; margin-left: -14px; }
.bx-f-app-row { display: flex; justify-content: center; flex-wrap: wrap; gap: 12px; }
.bx-app-btn {
  display: inline-flex; align-items: center; gap: 10px; min-width: 168px; height: 52px; padding: 0 16px;
  border: 1px solid #94a3b8; border-radius: 10px; background: #000; color: #fff; cursor: pointer; text-align: left;
  transition: border-color .2s ease, transform .2s ease;
}
.bx-app-btn:hover { border-color: #fff; transform: translateY(-1px); }
.bx-app-btn:focus-visible { outline: 2px solid var(--be-accent); outline-offset: 2px; }
.bx-app-btn svg { flex: 0 0 28px; width: 28px; height: 28px; }
.bx-app-btn small { display: block; font: 500 11px/1.1 var(--be-body); letter-spacing: .3px; color: #e2e8f0; }
.bx-app-btn b { display: block; font: 700 19px/1.15 var(--be-heading); }
/* install help pop-up */
.bx-app-help {
  position: fixed; inset: 0; z-index: 3000; display: none; align-items: center; justify-content: center; padding: 16px;
  background: rgba(15, 23, 42, .55);
}
.bx-app-help.is-open { display: flex; }
.bx-app-help-card {
  position: relative; width: 100%; max-width: 380px; padding: 24px 22px 18px; border-radius: 14px; background: #fff;
  color: var(--be-ink); box-shadow: 0 20px 50px rgba(15, 23, 42, .3); font: 400 15px/1.55 var(--be-body);
}
.bx-app-help-card h4 { margin: 0 0 12px; font: 700 18px/1.3 var(--be-heading); }
.bx-app-help-card ol { margin: 0; padding-left: 20px; }
.bx-app-help-card li { margin-bottom: 6px; }
.bx-app-help-card p { margin: 0 0 8px; }
.bx-app-help-note { margin-top: 10px !important; color: #64748b; font-size: 13px; }
.bx-app-help-x {
  position: absolute; top: 8px; right: 10px; width: 34px; height: 34px; border: 0; border-radius: 50%;
  background: #f1f5f9; color: var(--be-ink); font-size: 22px; line-height: 1; cursor: pointer;
}
/* phones: footer hidden except the app buttons (brothers-header.css keeps the rest off) */
@media (max-width: 760px) {
  .bx-footer { display: block !important; }
  .bx-footer-grid { display: block; padding: 24px 16px 20px; }
  .bx-f-contact, .bx-f-shops, .bx-footer-bottom, .bx-f-links > h3:first-child, .bx-f-linklist, .bx-f-pay-title, .bx-f-payments { display: none !important; }
  .bx-f-col { padding: 0 !important; border: 0 !important; }
  .bx-f-apps { margin-top: 0; }
  .bx-app-btn { min-width: 0; flex: 1 1 140px; }
}
/* bottom copyright */
.bx-footer-bottom { border-top: 1px solid rgba(148, 163, 184, .16); padding: 16px; text-align: center; }
.bx-footer-bottom p { margin: 0; color: #94a3b8; font-size: 13px; }
@media (max-width: 1000px) {
  .bx-footer-grid { grid-template-columns: 1fr 1fr; row-gap: 36px; }
  .bx-f-links { grid-column: 1 / -1; grid-row: 1; padding: 0 0 32px !important; border-left: 0 !important; border-bottom: 1px solid rgba(148, 163, 184, .2); }
  .bx-f-contact { padding-left: 0; }
}

/* home hero on phones: full-width slider, then the two side banners next to each other.
   .multi-module-230 is the hero's Journal multi-module id (Journal admin > Modules); update if it is rebuilt. */
@media (max-width: 760px) {
  .multi-module-230 .column-rs .multi-modules-row { margin-bottom: 10px; }
  .multi-module-230 .journal-slider { border-radius: 6px; overflow: hidden; }
  .multi-module-230 .column-banner { display: flex; gap: 10px; }
  .multi-module-230 .column-banner > .multi-modules-row { flex: 1 1 0; min-width: 0; margin: 0 !important; }
  .multi-module-230 .column-banner .swiper { margin-bottom: 0 !important; } /* room for carousel dots; the one-slide banner has none */
  .multi-module-230 .column-banner .box { margin-bottom: 0; }
  .multi-module-230 .column-banner img { width: 100%; height: auto; border-radius: 6px; }
  /* the left banner is a one-slide carousel; Swiper sizes it at load, so pin the slide to its half-width box */
  .multi-module-230 .column-banner .swiper-slide { width: 100% !important; margin-right: 0 !important; }
}

/* cart (checkout/cart.twig): visible title; phones get item cards, a -/+ stepper and a total + checkout bar above the bottom nav */
.bx-cart-title { color: var(--be-ink) !important; font: 700 24px/1.25 var(--be-heading) !important; text-transform: none !important; }
.bx-qty-btn, .bx-cart-bar { display: none; }
@media (max-width: 760px) {
  .bx-cart-title { font-size: 21px !important; margin: 4px 0 14px !important; padding: 0 !important; text-align: left !important; }
  .bx-cart-weight { display: none; }
  .bx-cart-items { border: 0 !important; overflow: visible !important; margin: 0 0 18px !important; }
  .bx-cart-items table, .bx-cart-items tbody { display: block; border: 0 !important; background: none !important; margin: 0 !important; }
  .bx-cart-items thead { display: none; }
  .bx-cart-items tbody tr {
    display: grid; grid-template-columns: 76px 1fr auto; column-gap: 12px; row-gap: 4px;
    grid-template-areas: "img name name" "img price price" "qty qty total";
    align-items: center; margin: 0 0 12px; padding: 12px; background: #fff !important;
    border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
  }
  .bx-cart-items tbody td { display: block; padding: 0 !important; border: 0 !important; background: none !important; text-align: left !important; width: auto !important; }
  .bx-cart-items td.image { grid-area: img; align-self: start; }
  .bx-cart-items td.image img { width: 76px; max-width: none !important; height: 76px; margin: 0 !important; object-fit: contain; padding: 4px; border: 1px solid #f1f5f9; border-radius: 10px; background: #fff; }
  .bx-cart-items td.name { grid-area: name; font: 400 12px/1.4 var(--be-body); color: #64748b; }
  .bx-cart-items td.name > a {
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 2px;
    font: 600 14px/1.35 var(--be-body) !important; color: var(--be-ink) !important;
  }
  .bx-cart-items td.name br { display: none; }
  .bx-cart-items td.name small { display: block; font-size: 12px; }
  .bx-cart-items td.model { display: none; }
  .bx-cart-items td.price { grid-area: price; display: block !important; font: 400 12px/1.4 var(--be-body); color: #64748b; }
  .bx-cart-items td.price::after { content: "each"; margin-left: 4px; font-family: var(--be-body); }
  .bx-cart-items td.total { grid-area: total; justify-self: end; font: 700 15px/1.2 var(--be-heading); color: var(--be-ink); white-space: nowrap; }
  .bx-cart-items td.quantity { grid-area: qty; margin-top: 8px; padding-top: 10px !important; border-top: 1px solid #f1f5f9 !important; }
  .bx-cart-items td.total { margin: 8px 0 0 -12px; padding: 10px 0 0 12px !important; border-top: 1px solid #f1f5f9 !important; align-self: stretch; display: flex !important; align-items: center; justify-content: flex-end; }
  .bx-cart-items td.price.bx-qty-one { display: none !important; }
  .bx-cart-items td.quantity .input-group { display: flex !important; align-items: center; gap: 0; max-width: none !important; width: auto !important; }
  .bx-cart-items td.quantity .input-group > * { flex: none; }
  .bx-cart-items .bx-qty-btn, .bx-cart-items td.quantity input.form-control { height: 34px; border: 1px solid #cbd5e1; background: #fff; }
  .bx-cart-items .bx-qty-btn {
    display: inline-flex; align-items: center; justify-content: center; width: 34px; padding: 0; color: var(--be-ink);
    font: 500 18px/1 var(--be-body); cursor: pointer; touch-action: manipulation;
  }
  .bx-cart-items .bx-qty-btn[data-step="-1"] { border-radius: 8px 0 0 8px; order: 1; }
  .bx-cart-items td.quantity input.form-control {
    order: 2; width: 40px !important; min-width: 0; margin: 0 !important; padding: 0 !important; text-align: center;
    border-left: 0; border-right: 0; border-radius: 0 !important; font: 600 14px/1 var(--be-body); color: var(--be-ink); box-shadow: none;
  }
  .bx-cart-items .bx-qty-btn[data-step="1"] { border-radius: 0 8px 8px 0; order: 3; }
  .bx-cart-items .bx-qty-btn:active { background: #f1f5f9; }
  .bx-cart-items td.quantity .input-group-btn { order: 4; display: flex; width: auto; margin-left: 8px; }
  .bx-cart-items .bx-qty-update { display: none !important; }
  .bx-cart-items .bx-remove {
    display: inline-flex !important; align-items: center; justify-content: center; width: 34px; height: 34px; margin: 0 !important;
    padding: 0 !important; border: 0 !important; border-radius: 8px !important; background: none !important; color: #94a3b8 !important; font-size: 18px;
  }
  .bx-cart-items .bx-remove i { color: inherit !important; }
  .bx-cart-items .bx-remove:active, .bx-cart-items .bx-remove:hover { color: #ef4444 !important; background: #fef2f2 !important; }
  .bx-cart-actions .secondary-title {
    font: 700 16px/1.3 var(--be-heading) !important; margin: 0 0 4px !important; padding: 0 !important;
    background: none !important; color: var(--be-ink) !important; text-align: left !important; text-transform: none !important;
  }
  .bx-cart-actions > p { font-size: 13px; color: #64748b; margin-bottom: 10px; }
  .bx-cart-actions .cart-total { width: 100% !important; margin: 0 !important; float: none !important; }
  .bx-cart-actions #total { border: 1px solid #e2e8f0 !important; border-radius: 12px; overflow: hidden; border-collapse: separate; background: #f8fafc; }
  .bx-cart-actions #total td { border: 0 !important; padding: 10px 14px !important; background: none !important; font: 400 14px/1.3 var(--be-body); color: #475569; }
  .bx-cart-actions #total tr:last-child td { border-top: 1px solid #e2e8f0 !important; font: 700 16px/1.3 var(--be-heading); color: var(--be-ink); }
  .bx-cart-actions #total td:first-child { text-align: left !important; }
  .bx-cart-actions .buttons { display: flex; flex-direction: column-reverse; gap: 10px; margin-top: 16px; }
  .bx-cart-actions .buttons > div { float: none !important; width: 100%; }
  .bx-cart-actions .buttons .button { display: block; width: 100%; height: 48px; line-height: 48px; padding: 0 !important; border-radius: 10px !important; text-align: center; font-weight: 700; }
  .bx-cart-actions .buttons .pull-left .button { height: auto; line-height: 1.4; background: none !important; border: 0 !important; color: var(--be-accent-dark) !important; box-shadow: none !important; }
  .bx-cart-bar {
    display: flex; align-items: center; gap: 12px; position: fixed; left: 0; right: 0; bottom: 62px; z-index: 1000;
    padding: 10px 16px; background: #fff; border-top: 1px solid #e2e8f0; box-shadow: 0 -4px 16px rgba(15, 23, 42, .08);
  }
  .bx-cart-bar-total { display: flex; flex-direction: column; min-width: 0; }
  .bx-cart-bar-total span { font: 400 12px/1.2 var(--be-body); color: #64748b; }
  .bx-cart-bar-total strong { font: 800 18px/1.25 var(--be-heading); color: var(--be-ink); white-space: nowrap; }
  .bx-cart-bar-btn {
    flex: 1; max-width: 220px; margin-left: auto; height: 46px; display: flex; align-items: center; justify-content: center;
    border-radius: 10px; background: var(--be-accent); color: var(--be-ink) !important; font: 700 15px/1 var(--be-heading); text-decoration: none !important;
  }
  .bx-cart-bar-btn:active { background: var(--be-accent-dark); color: #fff !important; }
  /* keep the end of the page clear of the bar */
  .bx-has-cart-bar #content { padding-bottom: 76px; }
  /* the payment-guidelines accordion (content_top) goes after the cart, with a readable title */
  .bx-has-cart-bar #content { display: flex; flex-direction: column; }
  .bx-has-cart-bar #content > .journal-accordion { order: 1; margin: 24px 0 0 !important; }
  .bx-has-cart-bar #content > .journal-accordion .box-heading {
    height: auto !important; margin: 0 0 4px !important; padding: 0 !important; background: none !important; border: 0 !important;
    color: var(--be-ink) !important; font: 700 16px/1.35 var(--be-heading) !important; text-transform: none !important; text-align: left !important;
    white-space: normal !important; overflow: visible !important;
  }
}
/* no wishlist (it needs customer accounts, which this store does not use): hide every add-to-wishlist control */
.product-grid-item .wishlist, .product-list-item .wishlist, .bx-wish,
a[onclick*="addToWishList"], a[onclick*="wishlist.add"], button[onclick*="addToWishList"], button[onclick*="wishlist.add"],
.product-info .right .wishlist-compare .links a[onclick*="addToWishList"] { display: none !important; } /* beats the inline-flex !important on product-page links */
/* sidebar (left/right columns): light sky tint so it reads apart from the white page */
.side-column .box { background-color: #f0f9ff; }
"""
open(out, 'w', encoding='utf-8', newline='\n').write(head + rules + tail)
print(len(rules.splitlines()), 'rules written')
