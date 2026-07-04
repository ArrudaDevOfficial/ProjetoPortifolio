# Brand Identity Shell Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Propagate the RafaMarketingg brand identity (colors, one display font, a signature accent-bar, and brand-consistent motion) into the SGT logged-in shell (`layouts/app.blade.php`), without touching auth screens, the welcome page, or internal views.

**Architecture:** Add brand design tokens to `tailwind.config.js`, add two reusable CSS building blocks (`.brand-gradient`, `.accent-bar`) plus an easing custom property to `resources/css/app.css`, then rewire `resources/views/layouts/app.blade.php` to consume those tokens/classes instead of its current hardcoded hex colors and generic blue/pink gradient.

**Tech Stack:** Laravel 11 Blade views, Tailwind CSS v3 (`tailwind.config.js`, PostCSS via Vite), Alpine.js (unaffected by this plan), bunny fonts (already used for Figtree).

## Global Constraints

- Palette tokens (verbatim from the approved spec, do not alter): `black #0a0a0a`, `beige #f2efe9`, `orange #ff6b35`, `magenta #e8348f`, `purple #5b3df0`.
- Scope is the shell only: `tailwind.config.js`, `resources/css/app.css`, `resources/views/layouts/app.blade.php`. Do NOT modify `resources/views/auth/*`, `resources/views/welcome.blade.php`, `resources/views/layouts/navigation.blade.php`, or any view under `resources/views/{projects,tasks,clients,employees,agenda,chat,productivity}`.
- No scroll-triggered fade-in and no stagger animations. Only apply the brand easing curve to transitions that already exist in the shell.
- Font change is limited to a new `font-display` utility (Anton) used solely for page header titles. The body/sans font stays Figtree everywhere.
- Testing note: this environment has no `pdo_sqlite` driver installed, so the existing PHPUnit feature tests (which also predate a `User`→`Employee` model rename and are already failing for unrelated reasons) cannot run here. This plan does not add PHPUnit tests. Verification instead uses `npm run build` (real PostCSS/Tailwind compilation) plus `grep` assertions against the compiled CSS and the edited source files — this is the correct-strength check for a CSS-token/markup-only change with no business logic.

---

### Task 1: Brand tokens in Tailwind config

**Files:**
- Modify: `tailwind.config.js`

**Interfaces:**
- Consumes: none.
- Produces: Tailwind utilities `bg-brand-black`, `bg-brand-beige`, `text-brand-black`, etc. (from `colors.brand.*`) and `font-display` (from `fontFamily.display`) — consumed by Task 3 and Task 4.

- [ ] **Step 1: Edit `tailwind.config.js` to add the brand color palette and display font**

Current content:

```js
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
```

Replace the `theme` block with:

```js
    theme: {
        extend: {
            colors: {
                brand: {
                    black: '#0a0a0a',
                    beige: '#f2efe9',
                    orange: '#ff6b35',
                    magenta: '#e8348f',
                    purple: '#5b3df0',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['Anton', ...defaultTheme.fontFamily.sans],
            },
        },
    },
```

- [ ] **Step 2: Verify the config compiles**

Run: `npm run build`
Expected: command exits `0`, no PostCSS/Tailwind config errors printed (no output referencing `tailwind.config.js`).

- [ ] **Step 3: Commit**

```bash
git add tailwind.config.js
git commit -m "Add RafaMarketingg brand color and display font tokens to Tailwind config"
```

---

### Task 2: Brand CSS building blocks in `app.css`

**Files:**
- Modify: `resources/css/app.css`

**Interfaces:**
- Consumes: `colors.brand.*` from Task 1 (via Tailwind's `theme()` function, resolved at build time).
- Produces: CSS custom property `--ease-brand`, and component classes `.brand-gradient` and `.accent-bar` — consumed by Task 3 and Task 4.

- [ ] **Step 1: Edit `resources/css/app.css`**

Current content:

```css
@tailwind base;
@tailwind components;
@tailwind utilities;
@layer base {
    html {
        font-size: 17px;
    }

    body {
        font-size: 1.05rem;
    }

    .text-xs  { font-size: 0.875rem !important; }
    .text-sm  { font-size: 1rem     !important; }
    .text-base{ font-size: 1.1rem   !important; }

    table td, table th {
        font-size: 1rem !important;
    }

    input, select, textarea, button {
        font-size: 1rem !important;
    }
}

@layer components {
    button.bg-white {
        @apply border border-gray-300 shadow-sm;
    }
}
```

Add `--ease-brand` inside the existing `@layer base` block (append to the `html` rule), and add `.brand-gradient` / `.accent-bar` inside the existing `@layer components` block:

```css
@layer base {
    html {
        font-size: 17px;
        --ease-brand: cubic-bezier(0.16, 1, 0.3, 1);
    }

    body {
        font-size: 1.05rem;
    }

    .text-xs  { font-size: 0.875rem !important; }
    .text-sm  { font-size: 1rem     !important; }
    .text-base{ font-size: 1.1rem   !important; }

    table td, table th {
        font-size: 1rem !important;
    }

    input, select, textarea, button {
        font-size: 1rem !important;
    }
}

@layer components {
    button.bg-white {
        @apply border border-gray-300 shadow-sm;
    }

    .brand-gradient {
        background: linear-gradient(135deg,
            theme('colors.brand.orange'),
            theme('colors.brand.magenta'),
            theme('colors.brand.purple'));
    }

    .accent-bar {
        height: 3px;
        background: linear-gradient(90deg,
            theme('colors.brand.orange'),
            theme('colors.brand.magenta'),
            theme('colors.brand.purple'));
    }
}
```

- [ ] **Step 2: Build and verify the new classes are emitted**

Run: `npm run build && grep -o "\-\-ease-brand:[^;]*" public/build/assets/*.css`
Expected: prints `--ease-brand:cubic-bezier(.16,1,.3,1)` (Tailwind/PostCSS may reformat whitespace/numbers, the property name and value must both be present).

Run: `grep -c "accent-bar" public/build/assets/*.css`
Expected: a number `>= 1`.

Run: `grep -c "brand-gradient" public/build/assets/*.css`
Expected: a number `>= 1`.

- [ ] **Step 3: Commit**

```bash
git add resources/css/app.css
git commit -m "Add brand-gradient, accent-bar, and easing token to app.css"
```

---

### Task 3: Shell chrome colors and gradient (sidebar, main background, active nav, floating button)

**Files:**
- Modify: `resources/views/layouts/app.blade.php`

**Interfaces:**
- Consumes: `bg-brand-black`, `bg-brand-beige` (Task 1) and `.brand-gradient` (Task 2).
- Produces: none (leaf change for this concern; Task 4 touches the same file for a different concern — header/motion — and can run independently after this task).

- [ ] **Step 1: Swap the body background from `bg-gray-100` to `bg-brand-beige`**

In `resources/views/layouts/app.blade.php`, change:

```html
<body class="font-sans antialiased bg-gray-100">
```

to:

```html
<body class="font-sans antialiased bg-brand-beige">
```

- [ ] **Step 2: Swap the sidebar background from the hardcoded hex to `bg-brand-black`**

Change:

```html
    <aside id="sidebar" class="w-64 text-white flex flex-col fixed inset-y-0 left-0 z-50 overflow-hidden"
           style="background-color: #111827;">
```

to:

```html
    <aside id="sidebar" class="w-64 text-white flex flex-col fixed inset-y-0 left-0 z-50 overflow-hidden bg-brand-black">
```

(the inline `style` attribute is removed entirely — the class list now carries the color).

- [ ] **Step 3: Replace the sidebar header gradient with `.brand-gradient`**

Change:

```html
        <div class="px-4 py-5 border-b border-gray-700 flex items-center justify-between"
             style="background: linear-gradient(135deg, #233ce6, #ff1b6c);">
```

to:

```html
        <div class="px-4 py-5 border-b border-gray-700 flex items-center justify-between brand-gradient">
```

- [ ] **Step 4: Replace the floating "open sidebar" button gradient with `.brand-gradient`**

Change:

```html
    <button id="btn-open"
            onclick="toggleSidebar()"
            class="hidden fixed top-4 left-4 z-50 text-white p-2 rounded-lg shadow-lg transition"
            style="background: linear-gradient(135deg, #233ce6, #ff1b6c);"
            title="Abrir menu">
```

to:

```html
    <button id="btn-open"
            onclick="toggleSidebar()"
            class="hidden fixed top-4 left-4 z-50 text-white p-2 rounded-lg shadow-lg transition brand-gradient"
            title="Abrir menu">
```

- [ ] **Step 5: Replace the `.nav-active` hardcoded gradient with the `brand-gradient` class on every nav link**

In the `<style>` block, delete this line entirely:

```css
        .nav-active { background: linear-gradient(135deg, #233ce6, #ff1b6c) !important; }
```

Then, for every nav link in the file that uses the `nav-active` ternary, replace `'nav-active text-white'` with `'brand-gradient text-white'`. There are 8 occurrences, one per link — Dashboard, Projetos, Tarefas, Agenda, Chat, Clientes (admin), Funcionários (admin), Produtividade (admin). Example (Dashboard link, the pattern is identical for the other 7):

Change:

```html
               {{ request()->routeIs('dashboard') ? 'nav-active text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
```

to:

```html
               {{ request()->routeIs('dashboard') ? 'brand-gradient text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
```

Apply the same `nav-active` → `brand-gradient` substitution to the other 7 route checks: `projects.*`, `tasks.*`, `agenda.*`, `chat.*`, `admin.clients.*`, `admin.employees.*`, `admin.productivity`.

- [ ] **Step 6: Verify no old hardcoded brand-unrelated colors remain and the build succeeds**

Run: `grep -n "#233ce6\|#ff1b6c\|#111827\|bg-gray-100\|nav-active" resources/views/layouts/app.blade.php`
Expected: no output (empty match — all four old colors and the `nav-active` class name are gone from this file).

Run: `npm run build && grep -c "brand-gradient" public/build/assets/*.css && grep -c "bg-brand-black\|bg-brand-beige" public/build/assets/*.css`
Expected: both grep counts are `>= 1` (JIT now sees the classes used in the blade file's content and emits them).

- [ ] **Step 7: Commit**

```bash
git add resources/views/layouts/app.blade.php
git commit -m "Replace generic blue/pink shell gradient with the RafaMarketingg brand palette"
```

---

### Task 4: Header display font, accent-bar, and brand easing on shell transitions

**Files:**
- Modify: `resources/views/layouts/app.blade.php`

**Interfaces:**
- Consumes: `font-display` (Task 1), `.accent-bar` (Task 2), `--ease-brand` (Task 2).
- Produces: none (final task in this plan).

- [ ] **Step 1: Add the Anton font link next to the existing Figtree link**

Change:

```html
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
```

to:

```html
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.bunny.net/css?family=anton:400&display=swap" rel="stylesheet" />
```

- [ ] **Step 2: Apply `font-display` and the `accent-bar` to the page header block**

Change:

```html
        @isset($header)
            <header class="bg-white shadow">
                <div class="max-w-7xl mx-auto py-4 px-6">
                    {{ $header }}
                </div>
            </header>
        @endisset
```

to:

```html
        @isset($header)
            <header class="bg-white shadow">
                <div class="max-w-7xl mx-auto py-4 px-6 font-display">
                    {{ $header }}
                </div>
                <div class="accent-bar"></div>
            </header>
        @endisset
```

- [ ] **Step 3: Swap `ease` for the brand easing curve on the shell's own transitions**

Change:

```css
        #sidebar { transition: width 0.25s ease, opacity 0.25s ease; }
        #main-content { transition: margin-left 0.25s ease; }
        .sidebar-label { transition: opacity 0.2s ease; }
```

to:

```css
        #sidebar { transition: width 0.25s var(--ease-brand), opacity 0.25s var(--ease-brand); }
        #main-content { transition: margin-left 0.25s var(--ease-brand); }
        .sidebar-label { transition: opacity 0.2s var(--ease-brand); }
```

(Tailwind's own `transition` utility class already used on the hover states of nav links and the floating button uses Tailwind's default timing function; this step only touches the three custom rules the shell defines itself.)

- [ ] **Step 4: Verify**

Run: `grep -c "var(--ease-brand)" resources/views/layouts/app.blade.php`
Expected: `3`.

Run: `grep -n "font-display\|accent-bar" resources/views/layouts/app.blade.php`
Expected: two matching lines (the header `div` and the `accent-bar` div from Step 2).

Run: `npm run build && grep -c "\.font-display" public/build/assets/*.css`
Expected: a number `>= 1`.

- [ ] **Step 5: Commit**

```bash
git add resources/views/layouts/app.blade.php
git commit -m "Add brand display font, accent-bar, and easing to the shell header/transitions"
```

---

### Task 5: Manual visual verification

**Files:** none (verification-only task).

**Interfaces:**
- Consumes: the fully updated shell from Tasks 1-4.
- Produces: sign-off that the shell renders correctly end-to-end (this plan has no automated way to check rendered pixels/contrast).

- [ ] **Step 1: Start the dev server**

Run: `npm run dev` (in one terminal) and `php artisan serve` (in another), or whatever local flow this project already uses to view the app in a browser.

- [ ] **Step 2: Log in and visually inspect the dashboard**

Check, on `/dashboard` and at least one other page that sets `$header` (e.g. `/clients`):
- Sidebar is solid black (`#0a0a0a`), not the old navy `#111827`.
- Main content area background is beige (`#f2efe9`), not gray.
- The active nav item shows the orange→magenta→purple gradient (`brand-gradient`), replacing the old blue→pink one.
- The floating "open sidebar" button (visible after collapsing the sidebar) shows the same brand gradient.
- The page header title renders in the Anton display font, and a thin 3-color gradient bar appears directly under the header.
- Toggling the sidebar open/closed still animates smoothly (now with the brand easing curve — this is a subtle timing-curve difference, not a visual color check).
- Text remains readable: white sidebar text on `#0a0a0a`, and dark card/table text on the new `#f2efe9` background.

- [ ] **Step 3: Report back**

Note any contrast or legibility issues found during the manual check. If everything looks correct, this plan is complete.
