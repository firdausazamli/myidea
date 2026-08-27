---
paths:
  - 'resources/js/pages/Learnings/**'
---

# Learnings

## The learning tree stays in the house cyan palette
The tree on the Learnings page is drawn in the app's cyan/slate palette, not botanical amber and green. Trunk, branches and date rings are cyan; only the leaf glyph uses emerald (already a Badge colour). An earlier amber-trunk version was rejected for clashing with every other page.

Structure maps to data, so keep it: trunk ring = one learned_on date, branch = one learning (title + source), leaf = the note. The trunk tapers thin-at-top to thick-at-base via `.trunk-taper` clip-path, which reads as "how long the record runs" — keep the fill opacity roughly constant down its length, or the fade cancels the taper and it looks like a plain line.

Branch limbs come from `branchShapes`; all three share the same start and tip heights so the diamond tip stays aligned, and each lifts away from the trunk immediately (a flat first control point reads as a detached stub). Below `lg` the trunk moves to the left edge and every branch faces right — left-side rows mirror with `lg:-scale-x-100`, and the root flare swaps to the right-splaying `mobileRootShapes`.
