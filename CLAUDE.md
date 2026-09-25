# Project: Atorit — Front-End Development Rules

## MANDATORY: Figma-to-Code Workflow

**Before implementing ANY Figma design**, you MUST invoke the `figma-pixel-perfect` skill:
```
/figma-pixel-perfect
```
This is non-negotiable. Do not write Blade, SCSS, or JS from a Figma design without loading this skill first. It enforces the exact extraction and verification protocol required for pixel-perfect output.


## Stack
- Laravel + Laravel Mix (Webpack)
- SCSS (resources/sass/), compiled to public/assets/css/
- JS (resources/js/), compiled to public/assets/js/
- Blade templates (resources/views/)
- Bootstrap 5, jQuery, SASS

## Front-End Pixel-Perfect Rules

### When implementing from Figma or any design reference

Extract and apply **every** value explicitly. Never approximate or guess.

**Typography**
- `font-size` — exact px/rem from design
- `font-weight` — exact numeric value (400, 500, 600, 700…)
- `line-height` — exact value (unitless or px)
- `letter-spacing` — exact value
- `font-family` — exact family name; verify it's loaded
- `text-align` — left / right / center (RTL: default right)
- `text-transform`, `text-decoration` — if present in design

**Colors**
- Use the exact HEX / RGBA from the design tool; never round or pick "close enough"
- Match opacity values exactly

**Spacing**
- `margin` and `padding` — every side individually, exact px/rem
- `gap` in flex/grid — exact value

**Layout & Sizing**
- `width`, `height`, `min-width`, `max-width`, `min-height`, `max-height` — exact values
- `border-radius` — per corner if they differ
- `border` — width, style, color
- `box-shadow` — x, y, blur, spread, color, inset flag

**Backgrounds**
- `background-color`, `background-image`, gradients — exact values
- `background-size`, `background-position`, `background-repeat`

**Flex / Grid**
- `flex-direction`, `justify-content`, `align-items`, `align-self`
- `flex-wrap`, `order`, `flex-grow`, `flex-shrink`
- `grid-template-columns/rows`, `grid-column/row` spans

**Direction (RTL/LTR)**
- This project is **RTL** (Persian). Default: `direction: rtl`, `text-align: right`
- For any component: check design for direction explicitly
- Use `margin-right`/`padding-right` instead of left equivalents where RTL applies
- Use logical CSS properties (`margin-inline-start`) when consistent with codebase

**Icons & Images**
- Never use remote CDN icon URLs in production code
- Download every icon/image to the appropriate local directory:
  - SVG icons → `public/assets/img/icons/`
  - Raster images → `public/assets/img/`
  - Background images → `public/assets/img/bg/`
- Reference them with the correct relative path or Laravel `asset()` helper
- Preserve original filename; if ambiguous, use a descriptive kebab-case name

**States**
- Implement `:hover`, `:focus`, `:active`, `:disabled` exactly as designed
- Match transition duration and easing if specified

**Responsive**
- Apply breakpoints exactly as defined in the design
- Mobile-first or desktop-first — follow the existing project convention (check resources/sass/responsive.scss)

## Code Conventions

- SCSS goes in `resources/sass/`; JS goes in `resources/js/`
- After changing SCSS/JS, run `npm run dev` (or `npm run prod` for production)
- Blade components/partials live under `resources/views/`
- Use existing SCSS variables from the project before hardcoding new values
- Do not add unused CSS rules or dead JS

## Asset Pipeline
- Compiled CSS: `public/assets/css/style.css`
- Compiled JS: `public/assets/js/app.js`
- Mix manifest: `public/mix-manifest.json`
