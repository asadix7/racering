---
name: figma-pixel-perfect
description: Implement or review a Figma design with exact design tokens, local assets, RTL and visual verification.
---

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

## Step 5 — Visual comparison & browser test (MANDATORY after finishing)

Do this once the implementation is complete and compiled. Do not mark the task done without it.

### 5a. Screenshot comparison
1. Take a screenshot of the Figma design node (Figma MCP `get_screenshot`, or the design reference provided).
2. Open the implemented page in the browser (built-in browser / `preview_start`) at the same viewport width as the design, and take a screenshot of it.
3. Compare the two side by side: layout, spacing, typography, colors, icons/images, alignment, RTL direction.
4. List every visible difference. Fix each one, recompile, and re-screenshot. Repeat until no differences remain.
5. Repeat for every responsive breakpoint that has a design (resize the browser to the design's width).

### 5b. Browser test
1. Load the page and confirm there are no console errors (`read_console_messages`) and no failed/404 requests (`read_network_requests`) for CSS, JS, fonts, icons, or images.
2. Exercise every interaction in the design: hover, focus, click, open/close (modals, dropdowns, tabs, accordions), form inputs, and validation.
3. Confirm the page works at each breakpoint with no horizontal overflow or broken layout.
4. Report to the user: what was compared, what differences were found and fixed, and the result of the browser test. Include the final screenshot. If anything could not be verified, say so explicitly.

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
- [ ] Affected build passes in CI or locally
- [ ] No 404s in browser Network tab
- [ ] Screenshot of the page compared against the design screenshot; all differences fixed
- [ ] Browser test run (console clean, interactions work, breakpoints checked)
