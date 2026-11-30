# Project memory

## Product intent & audience

- Digital marketing agency website for Spark Digits
- Target audience: prospective clients evaluating agency services and portfolio

## Brand personality & voice

- Modern, animated, professional, premium
- Emphasis on motion and interactivity to convey digital expertise
- Editorial tone in hero copy; restrained, agency-level language throughout

## Visual design & UX direction

- Color palette: deep maroon, warm cream, beige (kept consistent across all sections)
- Built with vanilla HTML/CSS/JS (no frameworks)
- Homepage hero: asymmetrical editorial layout
  - Deep maroon full-screen background
  - Large left-aligned headline ("Make your next move impossible to ignore.")
  - Right-side strategy dashboard visual with animated orbit rings, floating cards, growth bars, Spark Digits core mark
  - CTA with arrow interactions
  - Responsive single-column on tablets/phones
- Premium refinements applied site-wide:
  - Emoji icons replaced with elegant numbered markers for services
  - Monogram-style contact icons (replacing casual iconography)
  - Tightened typography spacing and letter spacing
  - Polished hover states on service icons
- Existing sections retained: infinite logo carousel, interactive portfolio, testimonial section with prev/next nav arrows, counters, contact
- Use valid HTML entities for special characters; avoid malformed numeric references

## Decisions, constraints & rationale

- Vanilla stack chosen for simplicity and direct browser rendering
- Testimonial nav arrows corrected from invalid character references to valid HTML entities after parsing error blocked page load
- Hero redesign: shifted from centered cream hero to asymmetrical editorial hero for premium, distinct feel
- Premium redesign: replaced casual emoji icons with numbered system and monogram marks to elevate visual language to agency-level professionalism; rationale is consistency and restraint over playfulness
- Existing navigation, portfolio, sliders, counters, and contact sections kept intact through all redesigns

## Open questions & assumptions

- No `.bolt/prompt` provided; global instructions may be added later
- Exact service offerings, portfolio items, and testimonial content not yet specified (placeholders in place)
- Further homepage or page differentiation may be requested; scope still open beyond hero and iconography refinements