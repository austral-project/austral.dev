/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { SplitText } from "gsap/SplitText";
import compare from "../compare/compare-motion.js";
import conversation from "../conversation/conversation.js";
import footer from "../footer/footer.js";
import hero from "../hero/hero.js";
import steps from "../steps/steps.js";
import reveal from "./reveal.js";

const LARGE = "(min-width: 62rem)";
const MOVING = "(prefers-reduced-motion: no-preference)";

/**
 * motion
 * The movements of the page. Without them (reduced motion), every section shows its content at once.
 *
 * @return {Function} stops them, before another page
 */
export default function motion()
{
  gsap.registerPlugin(ScrollTrigger, SplitText);
  // Read by the script of the layout: the hidden elements are now shown by the scripts
  document.documentElement.classList.add("is-motion-ready");

  // First: it moves the captures
  const media = gsap.matchMedia();
  media.add({ isLarge: LARGE, isMoving: MOVING }, (context) => (
    context.conditions.isLarge ? steps(context.conditions.isMoving) : undefined
  ));
  if (window.matchMedia(MOVING).matches)
  {
    // The lines of the titles depend on the font
    document.fonts.ready.then(() => {
      [hero, reveal, conversation, compare, footer].forEach((start) => start());
      ScrollTrigger.refresh();
      // The steps have changed the height of the page: back to the section of the address
      const id = window.location.hash.slice(1);
      if (id !== "")
      {
        document.getElementById(id)?.scrollIntoView({ behavior: "instant" });
      }
    });
  }

  return () => {
    media.revert();
    ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
  };
}
