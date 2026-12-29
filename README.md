# EOB theme: eventorganizersbangkok.com

A custom classic WordPress theme I built during my web development internship (Nov 2026) for an event-planning company in Bangkok. It replaced an Elementor site and went live on 19 Nov 2026.

**Live site:** https://eventorganizersbangkok.com/

## What it does
- "Design 2" look: black, gold and burgundy, with colour and font tokens as CSS variables in one place
- Converted 47 pages and 5 posts from Elementor to clean HTML with no URL changes and no lost text (built-in word check)
- Video gallery pages with a filterable grid and a pop-up player (YouTube click-to-play, no YouTube scripts until clicked)
- Contact form and two hiring forms (managers, performers) with file upload, without a form plugin
- Category, sub-page, About, Contact and blog templates, a moving review ribbon, and SEO / image / broken-link check tools in the admin

## Tech
Classic theme, PHP 7.4+, WordPress 6.3+, Rank Math. No page builder, no jQuery on the front end. Deployed with Git → Cloudways.

## Structure
```
functions.php    inc/ (features, converter, admin tools)    templates/    template-parts/    assets/
```

Built for BKK French Touch. Portfolio copy shared with permission: internal notes, history and settings removed.
