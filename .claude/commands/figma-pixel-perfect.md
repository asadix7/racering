# Skill: figma-pixel-perfect

Pixel-perfect front-end implementation from a Figma design. Follow every step in order.

## Step 1 — Extract all design tokens before writing a single line of code

Open the Figma file / node. Extract and write down every value:

### Typography
- [ ] font-family (exact name, check Google Fonts / local font file)
- [ ] font-size (px)
- [ ] font-weight (numeric: 300/400/500/600/700/800/900)
- [ ] line-height (unitless or px)
- [ ] letter-spacing (px or em)
- [ ] text-align (check RTL: should it be `right`?)
- [ ] text-transform, text-decoration if present

### Colors & Backgrounds
- [ ] Exact HEX or RGBA for every color (text, bg, border, shadow)
- [ ] Gradients: type (linear/radial), angle, stops with exact colors and positions
- [ ] Background images: download locally (see Step 2)
- [ ] Opacity values

### Spacing
- [ ] margin-top, margin-right, margin-bottom, margin-left (each side)
- [ ] padding-top, padding-right, padding-bottom, padding-left (each side)
- [ ] gap (flex/grid)

### Dimensions
- [ ] width, height (and min/max variants)
- [ ] border-radius (each corner if different)
- [ ] border: width, style, color

### Shadows
- [ ] box-shadow: x, y, blur, spread, color, inset flag
- [ ] text-shadow if present

### Layout
- [ ] flex-direction, justify-content, align-items, align-self, flex-wrap
- [ ] grid-template-columns/rows, gap
- [ ] position, top, right, bottom, left, z-index

### Direction
- [ ] Is this component LTR or RTL?
- [ ] Flip margin/padding sides accordingly
- [ ] Flip icon/arrow directions if mirrored

### States
- [ ] :hover styles
- [ ] :focus styles
- [ ] :active styles
- [ ] :disabled styles
- [ ] Transition: property, duration, easing

### Responsive
- [ ] Note every breakpoint with its override values

---

## Step 2 — Download all assets locally BEFORE writing markup

For every icon and image in the design:
1. Identify the asset (SVG, PNG, WebP, etc.)
2. Download it to the correct local folder:
   - SVG icons → `public/assets/img/icons/`
   - Raster images → `public/assets/img/`
   - Background/texture images → `public/assets/img/bg/`
3. Use a descriptive kebab-case filename matching its purpose
4. In Blade: use `{{ asset('assets/img/icons/icon-name.svg') }}`
5. In SCSS background: use relative path from the compiled CSS location
6. NEVER use a CDN URL or remote src for icons/images in production markup

---

## Step 3 — Implement

Write HTML/Blade and SCSS applying every extracted value from Step 1.

Rules:
- No approximations. If Figma says `font-size: 13px`, write `13px`, not `0.8rem` unless the project uses rem and you know the base.
- Apply all spacing values. Never skip a margin or padding that exists in the design.
- Use the project's existing SCSS variables for colors/spacing **only if they match exactly**. Otherwise define new ones or use the raw value.
- RTL is the default for this project. Always check direction per component.

---

## Step 4 — Compile & verify

```bash
npm run dev
```

Then check in browser:
- Compare side-by-side with Figma (use browser DevTools to inspect computed values)
- Check every state (:hover, :focus, :disabled)
- Check at every breakpoint defined in the design
- Verify icon/image paths resolve (no 404s in Network tab)
- Verify fonts are loading (check Network tab for font files)

---

## Checklist before marking done

- [ ] All font values match exactly
- [ ] All colors match exactly (use DevTools color picker to compare)
- [ ] All spacing (margin/padding/gap) matches exactly
- [ ] All dimensions match exactly
- [ ] Shadows, borders, border-radius match
- [ ] Background colors/images correct
- [ ] All icons/images downloaded locally, no remote URLs
- [ ] RTL direction correct for this component
- [ ] All interactive states implemented
- [ ] Responsive breakpoints applied
- [ ] `npm run dev` passes with no errors
- [ ] No 404s in browser Network tab
