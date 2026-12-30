/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";
import { capture, code, title, up } from "../motion/reveal.js";

/**
 * hero
 * The promise, played: the shapes of the logo open, the class is written, then the back office comes. The shapes then follow
 * the scroll at their own speed.
 *
 * @return {void}
 */
export default function hero()
{
  const section = document.querySelector("[data-hero]");
  if (!section)
  {
    return;
  }
  const [long, short] = section.querySelectorAll(".shape");
  [long, short].forEach((shape) => shape.removeAttribute("data-reveal"));
  const timeline = gsap.timeline()
    // A mask, not a scale: a change of its origin would move the shape, as it is rotated
    .fromTo(long, { clipPath: "inset(100% 0% 0% 0% round 50vw)" }, {
      clipPath: "inset(0% 0% 0% 0% round 50vw)",
      duration: 1.4,
      ease: "expo.out",
      clearProps: "clipPath"
    }, 0)
    .from(short, { scale: 0, duration: 1.2, ease: "expo.out" }, 0.2)
    .add(title(section.querySelector('[data-reveal="title"]')), 0.1);
  [...section.querySelectorAll('[data-reveal="up"]')].forEach((element, index) => timeline.add(up(element), 0.45 + index * 0.12));

  const card = section.querySelector(".hero-code [data-reveal]");
  if (card)
  {
    timeline.add(code(card), 0.6);
  }
  const image = section.querySelector('[data-reveal="capture"]');
  if (image)
  {
    timeline.add(capture(image), card ? 1.5 : 0.4);
  }

  [[long, -140], [short, -260]].forEach(([shape, distance]) => gsap.to(shape, {
    y: distance,
    ease: "none",
    scrollTrigger: { trigger: section, start: "top top", end: "bottom top", scrub: true }
  }));
}
